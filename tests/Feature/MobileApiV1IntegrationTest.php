<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileApiV1IntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_ping_endpoint_returns_api_metadata(): void
    {
        $this->getJson('/api/v1/ping')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('version', 'v1')
            ->assertJsonPath('khr_rate', 4100);
    }

    public function test_student_can_register_and_login_via_email_student_id_campus_id_or_prefix(): void
    {
        $reg = $this->postJson('/api/v1/register', [
            'name' => 'Dara Sok',
            'email' => 'dara@university.edu',
            'student_id' => 'STU2026',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $reg->assertCreated()
            ->assertJsonPath('user.student_id', 'STU2026')
            ->assertJsonPath('user.role', 'USER')
            ->assertJsonStructure(['token', 'user' => ['id', 'campus_id', 'wallet_balance_cents']]);

        $userId = (int) $reg->json('user.id');
        $campusId = 'USEA-'.str_pad((string) $userId, 4, '0', STR_PAD_LEFT);

        // Login with Student ID
        $this->postJson('/api/v1/login', [
            'student_id' => 'STU2026',
            'password' => 'password123',
        ])->assertOk()->assertJsonPath('user.id', $userId);

        // Login with Campus ID inside email/login field
        $this->postJson('/api/v1/login', [
            'login' => $campusId,
            'password' => 'password123',
        ])->assertOk()->assertJsonPath('user.id', $userId);

        // Login with university prefix
        $this->postJson('/api/v1/login', [
            'login' => 'dara',
            'password' => 'password123',
        ])->assertOk()->assertJsonPath('user.id', $userId);
    }

    public function test_profile_update_avatar_favorites_and_reviews_sync_with_web_database(): void
    {
        Storage::fake('public');

        $student = User::factory()->create([
            'name' => 'Sophea',
            'email' => 'sophea@university.edu',
            'password' => Hash::make('password123'),
        ]);
        Wallet::create(['user_id' => $student->id, 'balance' => 10000]);

        $cat = Category::create(['name' => 'Beverages']);
        $counter = Counter::create(['name' => 'Cafe Bar', 'slug' => 'cafe-bar', 'status' => 'active']);
        $item = MenuItem::create([
            'category_id' => $cat->id,
            'counter_id' => $counter->id,
            'name' => 'Iced Latte',
            'price' => 250,
            'is_available' => true,
        ]);

        Sanctum::actingAs($student);

        // Profile update
        $this->patchJson('/api/v1/me', [
            'name' => 'Sophea Keo',
            'student_id' => 'STU8899',
        ])->assertOk()
            ->assertJsonPath('user.name', 'Sophea Keo')
            ->assertJsonPath('user.student_id', 'STU8899');

        // Avatar upload
        $this->postJson('/api/v1/me/avatar', [
            'avatar' => UploadedFile::fake()->image('avatar.jpg', 120, 120),
        ])->assertOk()
            ->assertJsonPath('user.id', $student->id);
        $this->assertNotNull($student->fresh()->avatar_path);

        // Favorite toggle syncs with DB
        $this->postJson("/api/v1/menu/{$item->id}/favorite")
            ->assertOk()
            ->assertJsonPath('favorited', true);

        $this->assertTrue($student->favoriteMenuItems()->where('menu_items.id', $item->id)->exists());

        // Menu endpoint reflects favorite and mobile category mapping
        $this->getJson('/api/v1/menu')
            ->assertOk()
            ->assertJsonPath('0.id', $item->id)
            ->assertJsonPath('0.is_favorite', true)
            ->assertJsonPath('0.mobile_category', 'Drinks')
            ->assertJsonPath('0.price_khr', 10250);

        // Rating updates MenuItem rating_avg and rating_count
        $this->postJson("/api/v1/menu/{$item->id}/reviews", [
            'rating' => 5,
            'comment' => 'Great coffee!',
        ])->assertOk()
            ->assertJsonPath('rating_avg', 5)
            ->assertJsonPath('rating_count', 1);

        $this->assertSame('5.00', (string) $item->fresh()->rating_avg);
    }

    public function test_mobile_orders_work_across_wallet_cash_khqr_cancellation_and_staff_workflow(): void
    {
        $student = User::factory()->create(['email' => 'student@university.edu']);
        Wallet::create(['user_id' => $student->id, 'balance' => 5000]);

        $staff = User::factory()->create(['email' => 'chef@university.edu']);
        Wallet::create(['user_id' => $staff->id, 'balance' => 0]);

        $counterA = Counter::create(['name' => 'Asian Kitchen', 'slug' => 'asian-kitchen', 'status' => 'active']);
        $counterB = Counter::create(['name' => 'Tea Station', 'slug' => 'tea-station', 'status' => 'active']);
        $counterA->users()->attach($staff->id, ['role' => 'staff']);

        $catMain = Category::create(['name' => 'Rice & Noodles']);
        $catDrink = Category::create(['name' => 'Beverages']);

        $rice = MenuItem::create([
            'category_id' => $catMain->id,
            'counter_id' => $counterA->id,
            'name' => 'Pork Rice',
            'price' => 400,
            'is_available' => true,
        ]);
        $tea = MenuItem::create([
            'category_id' => $catDrink->id,
            'counter_id' => $counterB->id,
            'name' => 'Green Tea',
            'price' => 200,
            'is_available' => true,
        ]);

        Announcement::create([
            'title' => 'Lunch Promo',
            'body' => 'Fresh bowls ready!',
            'category' => 'promotion',
            'audience' => Announcement::AUDIENCE_ALL,
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);

        $this->getJson('/api/v1/announcements')
            ->assertOk()
            ->assertJsonPath('announcements.0.title', 'Lunch Promo');

        // 1. Multi-counter wallet order splits into 2 tickets & debits wallet
        Sanctum::actingAs($student);
        $walletOrderResp = $this->postJson('/api/v1/orders', [
            'items' => [
                ['menu_item_id' => $rice->id, 'quantity' => 2],
                ['menu_item_id' => $tea->id, 'quantity' => 1],
            ],
            'payment_method' => 'campus_wallet',
            'service_mode' => 'dine_in',
            'pickup_time' => '12:15 PM',
        ]);

        $walletOrderResp->assertCreated();
        $this->assertCount(2, $walletOrderResp->json('orders'));
        $this->assertSame(4000.0, (float) $student->wallet->fresh()->balance);

        // Student cancels pending wallet ticket -> refunded automatically
        $firstWalletOrderId = (int) $walletOrderResp->json('orders.0.id');
        $this->postJson("/api/v1/orders/{$firstWalletOrderId}/cancel")
            ->assertOk()
            ->assertJsonPath('order.status_value', OrderStatus::Cancelled->value);
        $this->assertSame(4800.0, (float) $student->wallet->fresh()->balance);

        // 2. KHQR order + Sandbox confirmation releases order to kitchen
        $khqrResp = $this->postJson('/api/v1/orders', [
            'items' => [
                ['menu_item_id' => $rice->id, 'quantity' => 1],
            ],
            'payment_method' => 'KHQR',
            'service_mode' => 'take_away',
        ])->assertCreated();

        $paymentId = (int) $khqrResp->json('payment.id');
        $khqrOrderId = (int) $khqrResp->json('order.id');
        $this->assertSame(Order::PAYMENT_AWAITING, Order::findOrFail($khqrOrderId)->payment_status);

        $this->postJson("/api/v1/payments/{$paymentId}/simulate")
            ->assertOk()
            ->assertJsonPath('payment.status', 'paid');
        $this->assertSame(Order::PAYMENT_PAID, Order::findOrFail($khqrOrderId)->payment_status);

        // 3. Cash order + Counter Staff lifecycle -> student notification
        $cashResp = $this->postJson('/api/v1/orders', [
            'items' => [
                ['menu_item_id' => $rice->id, 'quantity' => 1],
            ],
            'payment_method' => 'counter_cash',
        ])->assertCreated();
        $cashOrderId = (int) $cashResp->json('order.id');

        // Student is forbidden from staff endpoints
        $this->getJson('/api/v1/staff/orders')->assertForbidden();

        // Counter Staff works the order on Counter A
        Sanctum::actingAs($staff);
        $this->getJson('/api/v1/staff/orders')->assertOk();

        // Cannot complete before cash is confirmed
        $this->postJson("/api/v1/staff/orders/{$cashOrderId}/status", ['status' => 'completed'])
            ->assertStatus(422);

        $this->postJson("/api/v1/staff/orders/{$cashOrderId}/status", ['status' => 'preparing'])
            ->assertOk()
            ->assertJsonPath('order.mobile_status', 'Preparing');

        $this->postJson("/api/v1/staff/orders/{$cashOrderId}/status", ['status' => 'ready'])
            ->assertOk()
            ->assertJsonPath('order.mobile_status', 'Ready');

        $this->postJson("/api/v1/staff/orders/{$cashOrderId}/confirm-cash")
            ->assertOk()
            ->assertJsonPath('order.is_paid', true);

        $this->postJson("/api/v1/staff/orders/{$cashOrderId}/status", ['status' => 'completed'])
            ->assertOk()
            ->assertJsonPath('order.mobile_status', 'Completed');

        // Staff menu management
        $newMenuResp = $this->postJson('/api/v1/staff/menu', [
            'name' => 'Khmer Noodle Bowl',
            'price_khr' => 8200,
        ])->assertCreated();
        $newMenuId = (int) $newMenuResp->json('item.id');

        $this->patchJson("/api/v1/staff/menu/{$newMenuId}", [
            'is_available' => false,
        ])->assertOk()->assertJsonPath('item.is_available', false);

        // Student sees live updated order status and notifications
        Sanctum::actingAs($student);
        $this->getJson("/api/v1/orders/{$cashOrderId}")
            ->assertOk()
            ->assertJsonPath('mobile_status', 'Completed')
            ->assertJsonPath('is_paid', true);

        $notifResp = $this->getJson('/api/v1/notifications')->assertOk();
        $this->assertGreaterThan(0, count($notifResp->json('notifications')));

        $this->postJson('/api/v1/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }
}
