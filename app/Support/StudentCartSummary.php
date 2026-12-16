<?php

namespace App\Support;

use App\Models\MenuItem;
use App\Models\PromoCode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class StudentCartSummary
{
    /**
     * Supported customization add-on pricing in minor units (cents).
     */
    public const PORTION_SURCHARGES = [
        'regular' => 0,
        'large' => 150,
    ];

    public const ADDON_SURCHARGES = [
        'extra_egg' => 100,
        'extra_sauce' => 50,
        'extra_cheese' => 100,
        'upsize_drink' => 100,
    ];

    public const ADDON_LABELS = [
        'extra_egg' => 'Fried Egg (+$1.00)',
        'extra_sauce' => 'Extra Sauce (+$0.50)',
        'extra_cheese' => 'Extra Cheese (+$1.00)',
        'upsize_drink' => 'Large Drink (+$1.00)',
    ];

    /**
     * Calculate customization surcharge in cents from validated options.
     *
     * @param  array<int, string>  $addons
     */
    public static function customizationAddonPrice(string $portion = 'regular', array $addons = []): int
    {
        $total = self::PORTION_SURCHARGES[$portion] ?? 0;

        foreach (array_unique($addons) as $addon) {
            $total += self::ADDON_SURCHARGES[$addon] ?? 0;
        }

        return $total;
    }

    /**
     * Build readable customization labels for receipts and order cards.
     *
     * @param  array<string, mixed>  $options
     * @return list<string>
     */
    public static function formatCustomizationLabels(array $options): array
    {
        $labels = [];
        $portion = (string) ($options['portion'] ?? 'regular');
        if ($portion === 'large') {
            $labels[] = 'Large Portion';
        }

        $spice = (string) ($options['spice'] ?? '');
        if (in_array($spice, ['mild', 'medium', 'hot'], true)) {
            $labels[] = ucfirst($spice).' Spice';
        }

        $addons = is_array($options['addons'] ?? null) ? $options['addons'] : [];
        foreach ($addons as $addon) {
            if (isset(self::ADDON_LABELS[$addon])) {
                $labels[] = preg_replace('/\s*\([^)]+\)/', '', self::ADDON_LABELS[$addon]) ?? $addon;
            }
        }

        $note = trim((string) ($options['note'] ?? ''));
        if ($note !== '') {
            $labels[] = $note;
        }

        return $labels;
    }

    /**
     * Hydrate the current session basket, customizations, promo & Bite Points savings,
     * and recommended pairing items without duplicating queries.
     *
     * @return array{
     *     items: array<int, array{item: MenuItem, quantity: int, unitPrice: int|float, subtotal: int|float, customizations: array<string, mixed>, customLabels: list<string>}>,
     *     total: int|float,
     *     promoCode: string|null,
     *     promoTitle: string|null,
     *     promoDiscount: int,
     *     pointsRedeemed: int,
     *     pointsDiscount: int,
     *     discount: int,
     *     finalTotal: int|float,
     *     positionsCount: int,
     *     unitsCount: int,
     *     counterCount: int,
     *     pairings: Collection<int, MenuItem>
     * }
     */
    public static function forSession(int $pairingLimit = 3): array
    {
        /** @var array<int|string, int> $cart */
        $cart = session()->get('cart', []);
        /** @var array<int|string, array<string, mixed>> $cartOptions */
        $cartOptions = session()->get('cart_options', []);
        $items = [];
        $total = 0;
        $unitsCount = 0;
        $counterIds = [];

        if (! empty($cart)) {
            $menuItems = MenuItem::with('counter')
                ->whereIn('id', array_keys($cart))
                ->get()
                ->keyBy('id');

            foreach ($cart as $id => $quantity) {
                $menuItem = $menuItems->get($id);
                $qty = (int) $quantity;

                if ($menuItem && $qty > 0) {
                    $opts = is_array($cartOptions[$id] ?? null) ? $cartOptions[$id] : [];
                    $surcharge = self::customizationAddonPrice(
                        (string) ($opts['portion'] ?? 'regular'),
                        is_array($opts['addons'] ?? null) ? $opts['addons'] : [],
                    );
                    $unitPrice = (float) $menuItem->price + $surcharge;
                    $subtotal = $unitPrice * $qty;

                    $items[] = [
                        'item' => $menuItem,
                        'quantity' => $qty,
                        'unitPrice' => $unitPrice,
                        'subtotal' => $subtotal,
                        'customizations' => $opts,
                        'customLabels' => self::formatCustomizationLabels($opts),
                    ];
                    $total += $subtotal;
                    $unitsCount += $qty;
                    $counterIds[$menuItem->counter_id ? (int) $menuItem->counter_id : 0] = true;
                }
            }
        }

        $promoCode = null;
        $promoTitle = null;
        $promoDiscount = 0;
        $sessionPromo = session()->get('promo_code');

        if (is_string($sessionPromo) && $sessionPromo !== '' && $total > 0) {
            $promo = PromoCode::whereRaw('UPPER(code) = ?', [strtoupper($sessionPromo)])->first();
            if ($promo && $promo->isValidForAmount($total)) {
                $promoCode = $promo->code;
                $promoTitle = $promo->title;
                $promoDiscount = $promo->calculateDiscount($total);
            }
        }

        $pointsRedeemed = 0;
        $pointsDiscount = 0;
        $remaining = max(0, (int) round($total) - $promoDiscount);
        $user = Auth::user();

        if ($user && (bool) session()->get('redeem_bite_points', false) && $remaining >= 100 && (int) $user->bite_points >= 100) {
            $usableHundreds = min(intdiv((int) $user->bite_points, 100), intdiv($remaining, 100));
            if ($usableHundreds > 0) {
                $pointsRedeemed = $usableHundreds * 100;
                $pointsDiscount = $usableHundreds * 100;
            }
        }

        $discount = $promoDiscount + $pointsDiscount;
        $finalTotal = max(0, $total - $discount);

        $pairings = MenuItem::with(['counter', 'category'])
            ->where('menu_items.is_available', true)
            ->when(! empty($cart), fn ($q) => $q->whereNotIn('menu_items.id', array_keys($cart)))
            ->leftJoin('categories', 'categories.id', '=', 'menu_items.category_id')
            ->orderByRaw("CASE WHEN LOWER(COALESCE(categories.name, '')) LIKE '%beverage%' OR LOWER(COALESCE(categories.name, '')) LIKE '%drink%' OR LOWER(COALESCE(categories.name, '')) LIKE '%dessert%' OR LOWER(COALESCE(categories.name, '')) LIKE '%snack%' THEN 0 ELSE 1 END")
            ->orderBy('menu_items.price')
            ->select('menu_items.*')
            ->limit($pairingLimit)
            ->get();

        return [
            'items' => $items,
            'total' => $total,
            'promoCode' => $promoCode,
            'promoTitle' => $promoTitle,
            'promoDiscount' => $promoDiscount,
            'pointsRedeemed' => $pointsRedeemed,
            'pointsDiscount' => $pointsDiscount,
            'discount' => $discount,
            'finalTotal' => $finalTotal,
            'positionsCount' => count($items),
            'unitsCount' => $unitsCount,
            'counterCount' => count($counterIds),
            'pairings' => $pairings,
        ];
    }
}
