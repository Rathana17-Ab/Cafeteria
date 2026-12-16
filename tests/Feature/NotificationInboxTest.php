<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The bell in the student navigation is only worth having if the number on it
 * is right, so these cover the badge and the two things it can do.
 */
class NotificationInboxTest extends TestCase
{
    use RefreshDatabase;

    private function customer(int $balance = 100000): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Wallet::create(['user_id' => $user->id, 'balance' => $balance]);

        return $user;
    }

    private function placeOrder(User $user): Order
    {
        $category = Category::create(['name' => 'Mains', 'slug' => 'mains-'.uniqid()]);
        $item = MenuItem::create([
            'category_id' => $category->id,
            'name' => 'Signature Bowl',
            'price' => 5000,
            'is_available' => true,
        ]);

        return app(OrderService::class)->place($user, [$item->id => 1]);
    }

    public function test_the_inbox_lists_notifications(): void
    {
        $user = $this->customer();
        $order = $this->placeOrder($user);

        // Placing the order already stored its notification.

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee($order->reference_no);
    }

    public function test_opening_the_inbox_clears_the_badge(): void
    {
        $user = $this->customer();
        $order = $this->placeOrder($user);

        $this->assertSame(1, $user->unreadNotifications()->count());

        $this->actingAs($user)->get(route('notifications.index'))->assertOk();

        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_the_bell_shows_the_unread_count(): void
    {
        $user = $this->customer();
        $order = $this->placeOrder($user);

        $content = $this->actingAs($user)->get(route('menu.index'))->assertOk()->getContent();

        // The badge is only rendered when there is something unread.
        $this->assertMatchesRegularExpression(
            '/notifications[\s\S]{0,2000}badge rounded-pill/',
            $content,
            'The bell should show a badge while notifications are unread.'
        );
    }

    public function test_no_badge_when_everything_has_been_read(): void
    {
        $user = $this->customer();
        $order = $this->placeOrder($user);
        $user->notifications->markAsRead();

        $content = $this->actingAs($user)->get(route('menu.index'))->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression(
            '/badge rounded-pill/',
            $content,
            'A read notification should not leave a badge on the bell.'
        );
    }

    public function test_opening_a_notification_marks_it_read_and_follows_its_link(): void
    {
        $user = $this->customer();
        $order = $this->placeOrder($user);

        $id = $user->notifications()->sole()->id;

        $this->actingAs($user)
            ->get(route('notifications.read', $id))
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_one_student_cannot_read_another_students_notification(): void
    {
        $user = $this->customer();
        $order = $this->placeOrder($user);

        $id = $user->notifications()->sole()->id;
        $intruder = $this->customer();

        $this->actingAs($intruder)
            ->get(route('notifications.read', $id))
            ->assertNotFound();

        $this->assertSame(1, $user->unreadNotifications()->count());
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }

    public function test_admin_notification_bell_and_inbox_render_with_crystal_shell(): void
    {
        $admin = User::factory()->create([
            'email_verified_at' => now(),
            'is_admin' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('notification-dropdown is-crystal', false)
            ->assertSee('Open Notification Center', false);

        $this->actingAs($admin)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Operations / Inbox', false)
            ->assertSee('Notification Center', false);
    }

    public function test_reading_a_notification_handles_local_port_mismatch_and_blocks_external_urls(): void
    {
        $user = $this->customer();
        $order = $this->placeOrder($user);
        $notification = $user->notifications()->sole();

        $notification->forceFill([
            'data' => array_merge($notification->data, [
                'url' => 'http://localhost:8000/orders/'.$order->id,
            ]),
        ])->save();

        $this->actingAs($user)
            ->get('http://localhost:8001/notifications/'.$notification->id)
            ->assertRedirect('http://localhost:8001/orders/'.$order->id);

        $notification->forceFill([
            'data' => array_merge($notification->data, [
                'url' => 'https://evil.example/phish',
            ]),
        ])->save();

        $this->actingAs($user)
            ->get(route('notifications.read', $notification->id))
            ->assertRedirect(route('notifications.index'));
    }
}
