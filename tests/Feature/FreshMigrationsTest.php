<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FreshMigrationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_apply_from_scratch_and_orders_accept_every_status(): void
    {
        $user = User::factory()->create();
        $order = Order::create([
            'user_id' => $user->id,
            'total_amount' => 1000,
            'status' => 'pending',
        ]);

        foreach (['preparing', 'ready', 'completed', 'cancelled', 'pending'] as $status) {
            $order->update(['status' => $status]);
            $this->assertSame(OrderStatus::from($status), $order->fresh()->status, "Status {$status} was rejected");
        }
    }

    public function test_orders_status_column_has_no_check_constraint(): void
    {
        $sql = DB::selectOne(
            "SELECT sql FROM sqlite_master WHERE type='table' AND name='orders'"
        )->sql;

        $this->assertStringNotContainsString(
            'check',
            strtolower($sql),
            'orders.status still carries a CHECK constraint that rejects preparing/ready.'
        );
    }
}
