<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCartRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\MenuItem;
use App\Models\PromoCode;
use App\Support\StudentCartSummary;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(): View
    {
        $cartSummary = StudentCartSummary::forSession();
        $promoCodes = PromoCode::where('is_active', true)->orderBy('min_order_amount')->get();

        return view('cart.index', [
            'items' => $cartSummary['items'],
            'total' => $cartSummary['total'],
            'cartSummary' => $cartSummary,
            'promoCodes' => $promoCodes,
        ]);
    }

    public function add(AddToCartRequest $request, MenuItem $menuItem): RedirectResponse
    {
        $cart = session()->get('cart', []);
        $cart[$menuItem->id] = ($cart[$menuItem->id] ?? 0) + $request->quantity;
        session()->put('cart', $cart);

        $hasCustomization = $request->filled('portion')
            || $request->filled('spice')
            || $request->filled('addons')
            || $request->filled('note');

        if ($hasCustomization) {
            $options = session()->get('cart_options', []);
            $options[$menuItem->id] = [
                'portion' => $request->input('portion', 'regular'),
                'spice' => $request->input('spice', 'mild'),
                'addons' => array_values($request->input('addons', [])),
                'note' => trim((string) $request->input('note', '')),
            ];
            session()->put('cart_options', $options);
        }

        return back()->with('success', 'Item added to cart!');
    }

    public function update(UpdateCartItemRequest $request, MenuItem $menuItem): RedirectResponse
    {
        $cart = session()->get('cart', []);
        $options = session()->get('cart_options', []);

        if ($request->quantity > 0) {
            $cart[$menuItem->id] = $request->quantity;
        } else {
            unset($cart[$menuItem->id], $options[$menuItem->id]);
        }

        session()->put('cart', $cart);
        session()->put('cart_options', $options);

        if (empty($cart)) {
            session()->forget(['promo_code', 'redeem_bite_points']);
        }

        return back()->with('success', 'Cart updated!');
    }

    public function remove(MenuItem $menuItem): RedirectResponse
    {
        $cart = session()->get('cart', []);
        $options = session()->get('cart_options', []);
        unset($cart[$menuItem->id], $options[$menuItem->id]);
        session()->put('cart', $cart);
        session()->put('cart_options', $options);

        if (empty($cart)) {
            session()->forget(['promo_code', 'redeem_bite_points']);
        }

        return back()->with('success', 'Item removed from cart!');
    }

    public function clear(): RedirectResponse
    {
        session()->forget(['cart', 'cart_options', 'promo_code', 'redeem_bite_points']);

        return back()->with('success', 'Cart cleared!');
    }

    public function applyPromo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'promo_code' => ['required', 'string', 'max:40'],
        ]);

        $code = strtoupper(trim($validated['promo_code']));
        $promo = PromoCode::whereRaw('UPPER(code) = ?', [$code])->first();

        if (! $promo || ! $promo->is_active || ($promo->expires_at !== null && $promo->expires_at->isPast())) {
            return back()->with('error', "Promo code '{$code}' is invalid or expired.");
        }

        $summary = StudentCartSummary::forSession();
        if (! $promo->isValidForAmount($summary['total'])) {
            $min = \App\Support\Money::format($promo->min_order_amount);

            return back()->with('error', "Promo code '{$promo->code}' requires at least {$min} in your tray.");
        }

        session()->put('promo_code', $promo->code);

        return back()->with('success', "Promo '{$promo->code}' applied!");
    }

    public function removePromo(): RedirectResponse
    {
        session()->forget('promo_code');

        return back()->with('success', 'Promo code removed.');
    }

    public function toggleBitePoints(Request $request): RedirectResponse
    {
        $user = $request->user();
        $currentlyEnabled = (bool) session()->get('redeem_bite_points', false);

        if (! $currentlyEnabled && (int) ($user?->bite_points ?? 0) < 100) {
            return back()->with('error', 'You need at least 100 Bite Points to redeem a $1.00 reward.');
        }

        session()->put('redeem_bite_points', ! $currentlyEnabled);

        return back()->with(
            'success',
            ! $currentlyEnabled ? 'Bite Points reward applied to your order!' : 'Bite Points redemption turned off.'
        );
    }
}
