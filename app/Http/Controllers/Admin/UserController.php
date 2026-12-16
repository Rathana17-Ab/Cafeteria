<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UniversityRole;
use App\Enums\WalletTransactionType;
use App\Exceptions\InsufficientFunds;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustWalletRequest;
use App\Http\Requests\Admin\UpdateUserUniversityRoleRequest;
use App\Models\User;
use App\Notifications\WalletTransactionNotification;
use App\Services\WalletService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $userSummary = User::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_admin THEN 1 ELSE 0 END), 0) as admins')
            ->selectRaw('COALESCE(SUM(CASE WHEN email_verified_at IS NOT NULL THEN 1 ELSE 0 END), 0) as verified')
            ->selectRaw('COALESCE(SUM(CASE WHEN two_factor_confirmed_at IS NOT NULL THEN 1 ELSE 0 END), 0) as two_factor')
            ->selectRaw('COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) as new_7d', [now()->subDays(7)])
            ->selectRaw('COALESCE(SUM(bite_points), 0) as total_points')
            ->first();

        $totalUsers = (int) ($userSummary->total ?? 0);
        $adminCount = (int) ($userSummary->admins ?? 0);
        $verifiedCount = (int) ($userSummary->verified ?? 0);
        $twoFactorCount = (int) ($userSummary->two_factor ?? 0);
        $new7dCount = (int) ($userSummary->new_7d ?? 0);
        $totalPoints = (int) ($userSummary->total_points ?? 0);
        $staffCount = User::where('is_admin', false)->whereHas('counters')->count();

        $walletSummary = \App\Models\Wallet::query()
            ->selectRaw('COALESCE(SUM(CASE WHEN balance > 0 THEN 1 ELSE 0 END), 0) as funded')
            ->selectRaw('COALESCE(SUM(balance), 0) as total_balance')
            ->selectRaw('COALESCE(MAX(balance), 0) as max_balance')
            ->first();
        $fundedCount = (int) ($walletSummary->funded ?? 0);
        $totalWalletBalance = (int) round((float) ($walletSummary->total_balance ?? 0));
        $maxWalletBalance = (int) round((float) ($walletSummary->max_balance ?? 0));
        $avgFundedBalance = $fundedCount > 0 ? (int) round($totalWalletBalance / $fundedCount) : 0;

        $credits7d = (int) round((float) \App\Models\WalletTransaction::query()
            ->where('type', WalletTransactionType::Credit)
            ->where('created_at', '>=', now()->subDays(7))
            ->sum('amount'));

        $userStats = [
            'all' => $totalUsers,
            'admin' => $adminCount,
            'staff' => $staffCount,
            'student' => max(0, $totalUsers - $adminCount),
            'pure_student' => max(0, $totalUsers - $adminCount - $staffCount),
            'verified' => $verifiedCount,
            'unverified' => max(0, $totalUsers - $verifiedCount),
            'two_factor' => $twoFactorCount,
            'new_7d' => $new7dCount,
            'total_points' => $totalPoints,
            'funded' => $fundedCount,
            'empty' => max(0, $totalUsers - $fundedCount),
            'total_wallet_balance' => $totalWalletBalance,
            'avg_funded_balance' => $avgFundedBalance,
            'max_wallet_balance' => $maxWalletBalance,
            'credits_7d' => $credits7d,
        ];

        $query = User::with(['wallet', 'counters:id,name'])->withCount('orders');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            if ($request->role === 'admin') {
                $query->where('is_admin', true);
            } elseif ($request->role === 'student') {
                $query->where('is_admin', false);
            }
        }

        $walletFilter = $request->string('wallet')->value();
        if ($walletFilter === 'funded') {
            $query->whereHas('wallet', fn ($q) => $q->where('balance', '>', 0));
        } elseif ($walletFilter === 'empty') {
            $query->where(function ($q): void {
                $q->whereDoesntHave('wallet')
                    ->orWhereHas('wallet', fn ($wq) => $wq->where('balance', '<=', 0));
            });
        }

        $sort = $request->string('sort')->value();
        if ($sort === 'orders_desc') {
            $query->orderByDesc('orders_count')->orderBy('name');
        } elseif ($sort === 'name') {
            $query->orderBy('name');
        } else {
            $query->latest();
        }

        $users = $query->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users', 'userStats'));
    }

    public function show(User $user): View
    {
        $user->load([
            'wallet',
            'vendors:id,name,slug,status',
            'orders' => fn ($q) => $q->latest()->take(10),
            'wallet.transactions' => fn ($q) => $q->latest()->take(20),
        ]);

        return view('admin.users.show', compact('user'));
    }

    public function adjustWallet(AdjustWalletRequest $request, User $user, WalletService $wallets): RedirectResponse
    {
        $validated = $request->validated();

        $amount = (float) $validated['amount'];
        $type = WalletTransactionType::from($validated['type']);

        try {
            $transaction = $type->isCredit()
                ? $wallets->credit($user, $amount, $validated['description'])
                : $wallets->debit($user, $amount, $validated['description']);
        } catch (InsufficientFunds) {
            return back()->with('error', 'Insufficient wallet balance!');
        }

        $user->notify(new WalletTransactionNotification($transaction));

        return back()->with('success', 'Wallet adjusted successfully!');
    }

    public function toggleAdmin(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot change your own admin status!');
        }

        // forceFill, not update: is_admin is deliberately not mass-assignable,
        // so a plain update() silently dropped this and the button did nothing.
        $user->forceFill(['is_admin' => ! $user->is_admin])->save();

        return back()->with('success', 'Admin status updated!');
    }

    public function updateUniversityRole(UpdateUserUniversityRoleRequest $request, User $user): RedirectResponse
    {
        $roleValue = $request->validated('university_role');
        $role = $roleValue !== null ? UniversityRole::from((string) $roleValue) : null;

        $user->forceFill(['university_role' => $role])->save();

        $label = $role?->label() ?? 'Standard User';

        return back()->with('success', "University role updated to {$label}.");
    }
}
