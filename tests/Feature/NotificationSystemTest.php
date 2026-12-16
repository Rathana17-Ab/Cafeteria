<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\NotificationPreference;
use App\Models\PushSubscription;
use App\Models\User;
use App\Models\Wallet;
use App\Notifications\AnnouncementPublishedNotification;
use App\Notifications\BitePointsEarnedNotification;
use App\Notifications\Channels\WebPushChannel;
use App\Notifications\CounterNewOrderNotification;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\OrderReadyNotification;
use App\Notifications\OrderStatusNotification;
use App\Notifications\SecurityAlertNotification;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class NotificationSystemTest extends TestCase
{
    use RefreshDatabase;

    private function seedCounterAndDish(): array
    {
        $counter = Counter::create([
            'name' => 'Grill Station',
            'slug' => 'grill-station-'.uniqid(),
            'status' => 'active',
        ]);

        $category = Category::create(['name' => 'Mains', 'slug' => 'mains-'.uniqid()]);

        $dish = MenuItem::create([
            'category_id' => $category->id,
            'counter_id' => $counter->id,
            'name' => 'Grilled Chicken Bowl',
            'price' => 1200,
            'is_available' => true,
        ]);

        return [$counter, $dish];
    }

    private function makeCustomer(int $balance = 50000): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Wallet::create(['user_id' => $user->id, 'balance' => $balance]);

        return $user;
    }

    public function test_customer_order_notifies_customer_and_stall_owner_and_live_feed_updates_without_refresh(): void
    {
        [$counter, $dish] = $this->seedCounterAndDish();
        $customer = $this->makeCustomer();
        $stallOwner = User::factory()->create(['email_verified_at' => now()]);
        $counter->users()->attach($stallOwner->id, ['role' => 'admin']);

        // 1 & 2. Customer places order -> customer + stall owner notified
        $order = app(OrderService::class)->place($customer, [$dish->id => 1]);

        $this->assertTrue(
            $customer->notifications()->where('type', OrderPlacedNotification::class)->exists()
        );
        $this->assertTrue(
            $stallOwner->notifications()->where('type', CounterNewOrderNotification::class)->exists()
        );

        // 3 & 4. Stall owner accepts order (Preparing) -> customer live feed receives update without page reload
        $this->actingAs($stallOwner)
            ->put(route('counter.orders.update-status', [$counter, $order]), ['status' => 'preparing'])
            ->assertSessionHas('success');

        $this->assertTrue(
            $customer->notifications()->where('type', OrderStatusNotification::class)->exists()
        );

        $this->actingAs($customer)
            ->getJson(route('notifications.feed'))
            ->assertOk()
            ->assertJsonPath('unread_count', 2)
            ->assertJsonFragment(['title' => 'Order Accepted & Preparing']);

        // 5. Stall owner marks Ready -> customer receives ready-for-pickup notification
        $this->actingAs($stallOwner)
            ->put(route('counter.orders.update-status', [$counter, $order]), ['status' => 'ready'])
            ->assertSessionHas('success');

        $this->assertTrue(
            $customer->notifications()->where('type', OrderReadyNotification::class)->exists()
        );
    }

    public function test_admin_publishes_announcement_and_only_target_audience_receives_it(): void
    {
        [$counter] = $this->seedCounterAndDish();
        $admin = User::factory()->create(['email_verified_at' => now(), 'is_admin' => true]);
        $customer = $this->makeCustomer();
        $stallOwner = User::factory()->create(['email_verified_at' => now()]);
        $counter->users()->attach($stallOwner->id, ['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.announcements.store'), [
                'title' => 'Stall Hygiene Inspection Friday',
                'body' => 'Please ensure all counter prep areas are inspected by 8:00 AM.',
                'category' => 'general',
                'audience' => Announcement::AUDIENCE_STALL_OWNERS,
                'publish_now' => true,
            ])
            ->assertRedirect(route('admin.announcements.index'));

        $this->assertTrue(
            $stallOwner->notifications()->where('type', AnnouncementPublishedNotification::class)->exists()
        );
        $this->assertFalse(
            $customer->notifications()->where('type', AnnouncementPublishedNotification::class)->exists()
        );
    }

    public function test_user_can_mark_read_mark_all_read_delete_and_cannot_access_other_users_notifications(): void
    {
        [, $dish] = $this->seedCounterAndDish();
        $alice = $this->makeCustomer();
        $bob = $this->makeCustomer();

        $order1 = app(OrderService::class)->place($alice, [$dish->id => 1]);
        app(OrderService::class)->transition($order1, OrderStatus::Preparing);

        $firstId = $alice->notifications()->latest()->firstOrFail()->id;

        // 10. Bob cannot mark read or delete Alice's notification
        $this->actingAs($bob)->post(route('notifications.mark-read', $firstId))->assertNotFound();
        $this->actingAs($bob)->delete(route('notifications.destroy', $firstId))->assertNotFound();
        $this->assertSame(2, $alice->unreadNotifications()->count());

        // 8. Alice can mark individual notification read, mark all read, and delete
        $this->actingAs($alice)->postJson(route('notifications.mark-read', $firstId))
            ->assertOk()
            ->assertJson(['ok' => true, 'unread_count' => 1]);

        $this->actingAs($alice)->postJson(route('notifications.mark-all-read'))
            ->assertOk()
            ->assertJson(['ok' => true, 'unread_count' => 0]);

        $this->actingAs($alice)->deleteJson(route('notifications.destroy', $firstId))
            ->assertOk();

        $this->assertSame(1, $alice->notifications()->count());
    }

    public function test_notification_preferences_suppress_optional_channels_while_keeping_security_alerts(): void
    {
        [, $dish] = $this->seedCounterAndDish();
        $user = $this->makeCustomer();

        NotificationPreference::forUser($user)->update([
            'in_app_enabled' => true,
            'email_enabled' => false,
            'promotions_enabled' => false,
            'rewards_enabled' => false,
        ]);

        $promo = Announcement::create([
            'title' => '20% Off Smoothies',
            'body' => 'Use code SMOOTH20 today!',
            'category' => 'promotion',
            'audience' => Announcement::AUDIENCE_ALL,
            'is_published' => true,
            'published_at' => now(),
        ]);

        $order = app(OrderService::class)->place($user, [$dish->id => 1]);

        $promoNotification = new AnnouncementPublishedNotification($promo);
        $rewardNotification = new BitePointsEarnedNotification($order, 12);
        $securityNotification = new SecurityAlertNotification('Password changed', 'Password updated.');

        // Optional promo & reward channels suppressed
        $this->assertSame([], $promoNotification->via($user->fresh()));
        $this->assertSame([], $rewardNotification->via($user->fresh()));

        // Transactional security alert still delivers database + mail
        $securityChannels = $securityNotification->via($user->fresh());
        $this->assertContains('database', $securityChannels);
        $this->assertContains('mail', $securityChannels);
    }

    public function test_browser_push_subscription_enables_web_push_channel_and_cleanly_unsubscribes(): void
    {
        [, $dish] = $this->seedCounterAndDish();
        $user = $this->makeCustomer();

        $endpoint = 'https://fcm.googleapis.com/fcm/send/test-device-token-123';

        $this->actingAs($user)
            ->postJson(route('push-subscriptions.store'), [
                'endpoint' => $endpoint,
                'keys' => [
                    'p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM',
                    'auth' => 'tBHItJI5svbpez7KI4CCXg',
                ],
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $user->id,
            'endpoint' => $endpoint,
        ]);

        $order = app(OrderService::class)->place($user, [$dish->id => 1]);
        $notification = new OrderReadyNotification($order, 'Grill Station');

        $this->assertContains(WebPushChannel::class, $notification->via($user->fresh()));

        // Execute WebPushChannel safely (records last_used_at in local/test without VAPID keys)
        app(WebPushChannel::class)->send($user->fresh(), $notification);
        $this->assertNotNull(PushSubscription::where('user_id', $user->id)->firstOrFail()->last_used_at);

        // Unsubscribe removes endpoint and disables browser push preference
        $this->actingAs($user)
            ->deleteJson(route('push-subscriptions.destroy'), ['endpoint' => $endpoint])
            ->assertOk();

        $this->assertSame(0, $user->pushSubscriptions()->count());
        $this->assertFalse(NotificationPreference::forUser($user->fresh())->browser_push_enabled);
    }

    public function test_failed_notification_job_configuration_and_failure_handler(): void
    {
        [, $dish] = $this->seedCounterAndDish();
        $user = $this->makeCustomer();
        $order = app(OrderService::class)->place($user, [$dish->id => 1]);

        $notification = new OrderPlacedNotification($order);

        $this->assertSame(3, $notification->tries);
        $this->assertSame([10, 60, 180], $notification->backoff());
        $this->assertSame('notifications', $notification->viaQueue());

        Log::shouldReceive('error')
            ->once()
            ->withArgs(fn (string $msg, array $ctx): bool => str_contains($msg, 'failed permanently')
                && $ctx['notification'] === OrderPlacedNotification::class
                && $ctx['error'] === 'SMTP timeout');

        $notification->failed(new RuntimeException('SMTP timeout'));
    }
}
