<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Generates a year of trading history so the revenue drill-down has a shape to
 * show: a growth trend, weekday/weekend seasonality, the odd event-day spike,
 * and in-flight statuses that only appear near the present.
 */
class OrderSeeder extends Seeder
{
    /** Relative demand by weekday (0 = Sunday). Cafeterias peak before/after weekends. */
    private const WEEKDAY_WEIGHT = [0 => 0.55, 1 => 0.95, 2 => 1.00, 3 => 1.05, 4 => 1.25, 5 => 1.35, 6 => 0.70];

    /** A handful of days get an outsized rush, e.g. club fair or exam week. */
    private const EVENT_DAYS = 9;

    public function run(): void
    {
        $counters = Counter::all();
        $menuItems = MenuItem::all();
        $customers = User::where('is_admin', false)->get();

        if ($counters->isEmpty() || $menuItems->isEmpty() || $customers->isEmpty()) {
            return;
        }

        // Items cost between roughly $6 and $80 in cents.
        $prices = $menuItems->mapWithKeys(
            fn (MenuItem $item): array => [$item->id => (float) $item->price]
        );

        $today = Carbon::today();
        $start = Carbon::today()->subMonths(11)->startOfMonth();

        $eventDates = $this->pickEventDates($start, $today);
        $orders = [];
        $items = [];
        $sequence = 0;

        for ($date = $start->copy(); $date->lte($today); $date->addDay()) {
            $orderCount = $this->ordersForDay($date, $today, $eventDates);

            for ($n = 0; $n < $orderCount; $n++) {
                $placedAt = $this->timeOn($date);
                $status = $this->statusFor($placedAt, Carbon::now());
                $lines = $this->lines($menuItems, $prices);

                if ($lines === []) {
                    continue;
                }

                $subtotal = array_sum(array_map(
                    static fn (array $line): float => $line['price'] * $line['quantity'],
                    $lines
                ));

                $sequence++;
                $orderId = $sequence;

                $orders[] = [
                    'user_id' => $customers->random()->id,
                    'counter_id' => $counters->random()->id,
                    'total_amount' => $subtotal,
                    'status' => $status,
                    // Generated here rather than left to the model's creating
                    // hook, which this bulk insert deliberately bypasses.
                    'reference_no' => Order::generateReference(),
                    'created_at' => $placedAt,
                    'updated_at' => $placedAt,
                ];

                foreach ($lines as $line) {
                    $items[] = [
                        'order_id' => $orderId,
                        'menu_item_id' => $line['menu_item_id'],
                        'quantity' => $line['quantity'],
                        'price' => $line['price'],
                    ];
                }
            }
        }

        $this->settleTodaysOrders($orders, $today);

        $this->persist($orders, $items);
    }

    /**
     * Give today's orders a guaranteed spread of in-flight statuses.
     *
     * Rolling the dice per order cannot be relied on: on a quiet Sunday
     * morning only a handful of orders exist, and there is a fair chance none
     * of them lands on "pending" — leaving the counter queue and the dashboard
     * donut looking empty. The newest orders are therefore assigned by rank so
     * every in-flight status is always present.
     *
     * @param  list<array<string, mixed>>  $orders
     */
    private function settleTodaysOrders(array &$orders, Carbon $today): void
    {
        $todaysIndexes = [];

        foreach ($orders as $index => $order) {
            if (Carbon::parse($order['created_at'])->isSameDay($today)) {
                $todaysIndexes[] = $index;
            }
        }

        if ($todaysIndexes === []) {
            return;
        }

        // Newest first, so rank 0 is the order a student has just placed.
        usort($todaysIndexes, fn (int $a, int $b): int => $orders[$b]['created_at'] <=> $orders[$a]['created_at']);

        $ladder = [
            OrderStatus::Pending,
            OrderStatus::Preparing,
            OrderStatus::Preparing,
            OrderStatus::Ready,
            OrderStatus::Ready,
        ];

        foreach ($todaysIndexes as $rank => $index) {
            if (! isset($ladder[$rank])) {
                break;
            }

            $orders[$index]['status'] = $ladder[$rank];
        }
    }

    /**
     * How many orders land on a given day, factoring in the growth trend,
     * weekday seasonality and event spikes.
     *
     * @param  Collection<int, string>  $eventDates
     */
    private function ordersForDay(Carbon $date, Carbon $today, Collection $eventDates): int
    {
        // Demand ramps up across the year: ~55% in January, ~100% by December.
        $trend = 0.55 + (0.45 * ($date->month / 12));

        $expected = 26 * $trend * self::WEEKDAY_WEIGHT[$date->dayOfWeek];

        if ($eventDates->contains($date->toDateString())) {
            $expected *= 2.4;
        }

        // Today is still in progress, so only count the hours that have passed.
        if ($date->isSameDay($today)) {
            $expected *= max(0.15, Carbon::now()->hour / 24);
        }

        return max(0, (int) round($expected + fake()->numberBetween(-4, 4)));
    }

    /**
     * @return Collection<int, string>
     */
    private function pickEventDates(Carbon $start, Carbon $today): Collection
    {
        $span = max(1, $start->diffInDays($today));

        return collect(range(1, self::EVENT_DAYS))
            ->map(fn (): string => $start->copy()->addDays(fake()->numberBetween(0, $span))->toDateString())
            ->unique()
            ->values();
    }

    /**
     * Historical orders are settled; anything still in flight is recent.
     *
     * Ages are measured against the current time, not midnight: an order placed
     * at 11:00 this morning is four hours old at 15:00, and reading that as a
     * negative number would file every same-day order as brand new.
     */
    private function statusFor(Carbon $placedAt, Carbon $now): string
    {
        $ageInHours = (float) $placedAt->diffInHours($now);

        return match (true) {
            $ageInHours < 8 => fake()->randomElement(['preparing', 'preparing', 'ready', 'ready', 'completed']),
            $ageInHours < 24 => fake()->randomElement(['ready', 'completed', 'completed', 'completed', 'cancelled']),
            default => fake()->randomElement(['completed', 'completed', 'completed', 'completed', 'completed', 'cancelled']),
        };
    }

    /**
     * Two to four lines per basket, weighted towards the cheaper staples.
     *
     * @param  Collection<int, MenuItem>  $menuItems
     * @param  Collection<int, float>  $prices
     * @return list<array{menu_item_id: int, quantity: int, price: float}>
     */
    private function lines(Collection $menuItems, Collection $prices): array
    {
        $lines = [];
        $picked = $menuItems->shuffle()->take(fake()->numberBetween(2, 4));

        foreach ($picked as $item) {
            $price = $prices->get($item->id);

            if ($price === null) {
                continue;
            }

            // Cheaper items get ordered in larger quantities.
            $quantity = $price <= 2500 ? fake()->numberBetween(1, 4) : fake()->numberBetween(1, 2);

            $lines[] = [
                'menu_item_id' => $item->id,
                'quantity' => $quantity,
                'price' => $price,
            ];
        }

        return $lines;
    }

    /**
     * Campus cafeterias serve lunch and dinner; nothing at 3am.
     *
     * Orders placed today are clamped to the current time so history never
     * contains a timestamp that has not happened yet.
     */
    private function timeOn(Carbon $date): Carbon
    {
        $time = $date->copy()->setTime(
            fake()->randomElement([11, 11, 12, 12, 12, 13, 13, 14, 17, 17, 18, 18, 19]),
            fake()->numberBetween(0, 59),
        );

        $now = Carbon::now();

        if ($date->isSameDay($now) && $time->greaterThan($now)) {
            return $now->copy()->subMinutes(fake()->numberBetween(0, 90));
        }

        return $time;
    }

    /**
     * @param  list<array<string, mixed>>  $orders
     * @param  list<array<string, mixed>>  $items
     */
    private function persist(array $orders, array $items): void
    {
        DB::transaction(function () use ($orders, $items): void {
            foreach (array_chunk($orders, 500) as $chunk) {
                DB::table('orders')->insert($chunk);
            }

            // Item rows were keyed against the sequence the loop produced, so
            // shift them onto whatever ids the orders table actually assigned.
            $offset = DB::table('orders')->max('id') - count($orders);

            foreach (array_chunk($items, 800) as $chunk) {
                foreach ($chunk as $index => $row) {
                    $chunk[$index]['order_id'] += $offset;
                }

                DB::table('order_items')->insert($chunk);
            }
        });
    }
}
