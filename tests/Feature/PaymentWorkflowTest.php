<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Models\Wallet;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function seedMenu(): array
    {
        $counter = Counter::create([
            'name' => 'Asian Kitchen',
            'slug' => 'asian-kitchen',
            'status' => 'active',
        ]);

        $category = Category::create(['name' => 'Drinks']);

        $dish = MenuItem::create([
            'category_id' => $category->id,
            'counter_id' => $counter->id,
            'name' => 'Iced Coffee',
            'price' => 2500, // $25.00
            'is_available' => true,
        ]);

        return [$counter, $dish];
    }

    public function test_khqr_checkout_creates_awaiting_payment_bill_and_sandbox_settlement_releases_to_kitchen(): void
    {
        [$counter, $dish] = $this->seedMenu();
        $student = User::factory()->create();
        Wallet::create(['user_id' => $student->id, 'balance' => 0]);

        $this->actingAs($student)->post(route('cart.add', $dish), ['quantity' => 1])->assertRedirect();

        $response = $this->actingAs($student)->post(route('orders.store'), [
            'payment_method' => 'khqr_demo',
            'service_mode' => 'pickup',
            'pickup_slot' => 'asap',
        ]);

        $payment = Payment::firstOrFail();
        $order = $payment->orders()->firstOrFail();

        $response->assertRedirect(route('payments.khqr.show', $payment));
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
        $this->assertSame(Order::PAYMENT_AWAITING, $order->payment_status);
        $this->assertNotEmpty($payment->khqr_payload);
        $this->assertSame(md5($payment->khqr_payload), $payment->khqr_md5);

        // Hidden from kitchen queue until paid
        $this->assertSame(0, Order::kitchenVisible()->whereKey($order->id)->count());
        $this->assertFalse(app(OrderService::class)->transition($order, OrderStatus::Preparing));

        // Renders QR screen with inline SVG
        $this->actingAs($student)
            ->get(route('payments.khqr.show', $payment))
            ->assertOk()
            ->assertSee('Scan to Pay with Bakong KHQR')
            ->assertSee($payment->reference)
            ->assertSee('<svg', false);

        // Sandbox simulation confirms payment and releases ticket to kitchen
        $this->actingAs($student)
            ->post(route('payments.khqr.simulate', $payment))
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(Payment::STATUS_PAID, $payment->fresh()->status);
        $this->assertSame(Order::PAYMENT_PAID, $order->fresh()->payment_status);
        $this->assertNotNull($order->fresh()->paid_at);
        $this->assertSame(1, Order::kitchenVisible()->whereKey($order->id)->count());
        $this->assertTrue(app(OrderService::class)->transition($order->fresh(), OrderStatus::Preparing));
    }

    public function test_live_bakong_api_polling_confirms_khqr_payment(): void
    {
        config([
            'services.bakong.token' => 'test-bakong-token',
            'services.bakong.account_id' => 'campusdining@aclb',
            'services.bakong.api_url' => 'https://api-bakong.nbc.gov.kh',
        ]);

        [, $dish] = $this->seedMenu();
        $student = User::factory()->create();

        $orders = app(OrderService::class)->placeSplitByCounter($student, [$dish->id => 1], null, 'asap', [
            'payment_method' => 'khqr_demo',
        ]);
        $order = $orders->firstOrFail();
        $payment = $order->payment()->firstOrFail();

        Http::fake([
            'https://api-bakong.nbc.gov.kh/v1/check_transaction_by_md5' => Http::response([
                'responseCode' => 0,
                'data' => [
                    'hash' => 'NBC-HASH-998877',
                    'fromAccountId' => 'student@aba',
                    'amount' => 25.00,
                    'currency' => 'USD',
                ],
            ]),
        ]);

        $this->actingAs($student)
            ->getJson(route('payments.khqr.status', $payment))
            ->assertOk()
            ->assertJson([
                'status' => 'paid',
                'payment_status' => Payment::STATUS_PAID,
            ]);

        $this->assertSame('NBC-HASH-998877', $payment->fresh()->bank_hash);
        $this->assertSame(Order::PAYMENT_PAID, $order->fresh()->payment_status);
    }

    public function test_overdue_khqr_payments_expire_via_artisan_command(): void
    {
        [, $dish] = $this->seedMenu();
        $student = User::factory()->create();

        $orders = app(OrderService::class)->placeSplitByCounter($student, [$dish->id => 1], null, 'asap', [
            'payment_method' => 'khqr_demo',
        ]);
        $order = $orders->firstOrFail();
        $payment = $order->payment()->firstOrFail();
        $payment->forceFill(['expires_at' => now()->subMinute()])->save();

        $this->artisan('payments:expire')->assertSuccessful();

        $this->assertSame(Payment::STATUS_EXPIRED, $payment->fresh()->status);
        $this->assertSame(Order::PAYMENT_EXPIRED, $order->fresh()->payment_status);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_counter_cash_order_requires_cash_confirmation_before_completion_and_caps_unpaid_spam(): void
    {
        [$counter, $dish] = $this->seedMenu();
        $student = User::factory()->create();
        $staff = User::factory()->create();
        $counter->users()->attach($staff->id, ['role' => 'staff']);

        $orderService = app(OrderService::class);
        $order1 = $orderService->place($student, [$dish->id => 1], null, 'asap', ['payment_method' => 'counter_cash']);
        $order2 = $orderService->place($student, [$dish->id => 1], null, 'asap', ['payment_method' => 'counter_cash']);

        $this->assertSame(Order::PAYMENT_CASH_DUE, $order1->payment_status);
        $this->assertSame(Order::PAYMENT_CASH_DUE, $order2->payment_status);

        // Third active unpaid cash order blocked by anti-spam cap
        $this->expectException(\DomainException::class);
        try {
            $orderService->place($student, [$dish->id => 1], null, 'asap', ['payment_method' => 'counter_cash']);
        } finally {
            // Staff cannot mark Completed before confirming cash
            $this->actingAs($staff)
                ->put(route('counter.orders.update-status', [$counter, $order1]), ['status' => 'completed'])
                ->assertSessionHas('error');
            $this->assertSame(OrderStatus::Pending, $order1->fresh()->status);

            // Staff confirms cash collected -> order becomes paid -> now Completed succeeds
            $this->actingAs($staff)
                ->post(route('counter.orders.confirm-cash', [$counter, $order1]))
                ->assertSessionHas('success');

            $this->assertSame(Order::PAYMENT_PAID, $order1->fresh()->payment_status);
            $this->assertNotNull($order1->fresh()->paid_at);

            $this->actingAs($staff)
                ->put(route('counter.orders.update-status', [$counter, $order1]), ['status' => 'completed'])
                ->assertSessionHas('success');
            $this->assertSame(OrderStatus::Completed, $order1->fresh()->status);
        }
    }
}
