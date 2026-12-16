<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\WalletTransactionType;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReportDemoSeeder extends Seeder
{
    public function run(): void
    {
        $students = User::query()->where('is_admin', false)->get();
        if ($students->isEmpty()) {
            $students = User::query()->take(5)->get();
        }

        $counters = Counter::query()->get();
        $items = MenuItem::query()->where('is_available', true)->get();
        if ($items->isEmpty()) {
            $items = MenuItem::query()->get();
        }

        if ($students->isEmpty() || $counters->isEmpty()) {
            return;
        }

        $itemCount = $items->count();
        if ($itemCount === 0) {
            return;
        }

        // Weighted campus timetable hours (heaviest at 10 AM, 12 PM lunch rush, 3 PM, 5 PM)
        $hourWeights = [
            7 => 2, 8 => 3, 9 => 4, 10 => 7, 11 => 6,
            12 => 14, 13 => 8, 14 => 4, 15 => 7, 16 => 4, 17 => 8, 18 => 3,
        ];
        $hourPool = [];
        foreach ($hourWeights as $h => $w) {
            for ($i = 0; $i < $w; $i++) {
                $hourPool[] = $h;
            }
        }

        DB::transaction(function () use ($students, $counters, $items, $itemCount, $hourPool): void {
            // Seed realistic orders across the last 21 days including today
            for ($daysAgo = 20; $daysAgo >= 0; $daysAgo--) {
                $ordersToday = $daysAgo === 0 ? 18 : random_int(8, 16);

                for ($k = 0; $k < $ordersToday; $k++) {
                    $student = $students->random();
                    $hour = $hourPool[array_rand($hourPool)];
                    $minute = random_int(0, 59);
                    $timestamp = now()->subDays($daysAgo)->setTime($hour, $minute, random_int(0, 59));
                    if ($timestamp->isFuture()) {
                        $timestamp = now()->subMinutes(random_int(5, 180));
                    }

                    $pickedItems = $items->random(random_int(1, min(3, $itemCount)));
                    $counter = $pickedItems->first()->counter_id
                        ? $counters->firstWhere('id', $pickedItems->first()->counter_id) ?? $counters->random()
                        : $counters->random();

                    $total = 0;
                    $lineRows = [];
                    foreach ($pickedItems as $dish) {
                        $qty = random_int(1, 2);
                        $price = (int) $dish->price;
                        $total += $price * $qty;
                        $lineRows[] = [
                            'menu_item_id' => $dish->id,
                            'quantity' => $qty,
                            'price' => $price,
                        ];
                    }

                    // ~90% completed, ~6% cancelled, ~4% active today
                    $roll = random_int(1, 100);
                    $status = OrderStatus::Completed;
                    if ($daysAgo === 0 && $roll > 90) {
                        $status = $roll > 95 ? OrderStatus::Ready : OrderStatus::Preparing;
                    } elseif ($roll <= 6) {
                        $status = OrderStatus::Cancelled;
                    }

                    $order = new Order([
                        'user_id' => $student->id,
                        'counter_id' => $counter->id,
                        'reference_no' => 'ORD-'.strtoupper(Str::random(7)),
                        'total_amount' => $total,
                        'status' => $status,
                        'payment_method' => $roll % 3 === 0 ? 'khqr' : 'campus_wallet',
                        'payment_status' => $status === OrderStatus::Cancelled ? 'refunded' : 'paid',
                        'paid_at' => $timestamp,
                    ]);
                    $order->created_at = $timestamp;
                    $order->updated_at = $timestamp;
                    $order->save();

                    foreach ($lineRows as $line) {
                        $oi = new OrderItem(array_merge($line, ['order_id' => $order->id]));
                        $oi->created_at = $timestamp;
                        $oi->updated_at = $timestamp;
                        $oi->save();
                    }
                }
            }

            // Seed recent wallet credits & debits so Wallet Flow & Credits KPI pop
            foreach ($students->take(6) as $idx => $student) {
                $wallet = Wallet::firstOrCreate(
                    ['user_id' => $student->id],
                    ['balance' => 1500]
                );

                $creditTime = now()->subDays($idx)->setTime(9 + ($idx % 4), 15);
                $creditAmt = random_int(1000, 3500);
                $debitAmt = random_int(400, 1200);

                $creditTxn = new WalletTransaction([
                    'wallet_id' => $wallet->id,
                    'type' => WalletTransactionType::Credit,
                    'amount' => $creditAmt,
                    'description' => 'Bakong KHQR Campus Top-up',
                ]);
                $creditTxn->created_at = $creditTime;
                $creditTxn->updated_at = $creditTime;
                $creditTxn->save();

                $debitTxn = new WalletTransaction([
                    'wallet_id' => $wallet->id,
                    'type' => WalletTransactionType::Debit,
                    'amount' => $debitAmt,
                    'description' => 'Cafeteria Meal Settlement',
                ]);
                $debitTxn->created_at = $creditTime->addHours(3);
                $debitTxn->updated_at = $creditTime->addHours(3);
                $debitTxn->save();
            }
        });
    }
}
