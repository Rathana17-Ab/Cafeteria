<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PromoCode;
use App\Support\StudentCartSummary;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class HelpController extends Controller
{
    public function index(): View
    {
        $cartSummary = StudentCartSummary::forSession();
        $recentOrders = Auth::check()
            ? Auth::user()->orders()->with('counter')->latest()->limit(5)->get()
            : collect();
        $promoCodes = PromoCode::where('is_active', true)->orderBy('min_order_amount')->get();

        return view('help.index', compact('cartSummary', 'recentOrders', 'promoCodes'));
    }
}
