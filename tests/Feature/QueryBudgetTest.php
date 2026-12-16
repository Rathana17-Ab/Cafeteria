<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QueryBudgetTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->forceFill(['is_admin' => true])->save();

        return $user->fresh();
    }

    public function test_dashboard_query_count_is_bounded(): void
    {
        $this->seedVolume();

        $this->actingAs($this->admin());

        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->get('/admin')->assertOk();
        $log = DB::getQueryLog();
        DB::disableQueryLog();

        $count = count($log);

        fwrite(STDERR, "\n  dashboard queries: {$count}\n");
        foreach ($log as $i => $q) {
            $sql = preg_replace('/\s+/', ' ', $q['query']);
            fwrite(STDERR, sprintf("    %2d  %3dms  %s\n", $i + 1, $q['time'], substr($sql, 0, 120)));
        }

        // Was 30 before the aggregates were folded into single passes.
        $this->assertLessThanOrEqual(
            16,
            $count,
            "Dashboard issued {$count} queries; budget is 16."
        );
    }

    private function seedVolume(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        foreach (['completed', 'pending', 'cancelled', 'preparing', 'ready'] as $status) {
            Order2::make($user->id, $status);
        }
    }
}

class Order2
{
    public static function make(int $userId, string $status): void
    {
        Order::create([
            'user_id' => $userId,
            'total_amount' => 1500,
            'status' => $status,
        ]);
    }
}
