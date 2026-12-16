<?php

namespace App\Providers;

use App\Models\BusinessAgreement;
use App\Models\CashierSession;
use App\Models\Counter;
use App\Models\CounterSettlement;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancialTransaction;
use App\Models\GoodsReceipt;
use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Recipe;
use App\Models\StockCount;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Models\Vendor;
use App\Observers\DashboardStatsInvalidator;
use App\Policies\BusinessAgreementPolicy;
use App\Policies\CashierSessionPolicy;
use App\Policies\CounterPolicy;
use App\Policies\CounterSettlementPolicy;
use App\Policies\ExpenseCategoryPolicy;
use App\Policies\ExpensePolicy;
use App\Policies\FinancialTransactionPolicy;
use App\Policies\GoodsReceiptPolicy;
use App\Policies\IngredientPolicy;
use App\Policies\InventoryItemPolicy;
use App\Policies\PurchaseOrderPolicy;
use App\Policies\PurchaseRequestPolicy;
use App\Policies\RecipePolicy;
use App\Policies\StockCountPolicy;
use App\Policies\StockTransferPolicy;
use App\Policies\SupplierInvoicePolicy;
use App\Policies\SupplierPolicy;
use App\Policies\VendorPolicy;
use App\Services\DashboardStats;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureDefaults();
        $this->registerPolicies();
        $this->registerDashboardCacheInvalidation();
        $this->shareAdminNavBadge();
        $this->shareUnreadNotificationCount();
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Paginator::defaultView('components.pagination.pill');
        Paginator::defaultSimpleView('components.pagination.pill');

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    protected function registerPolicies(): void
    {
        Gate::policy(Counter::class, CounterPolicy::class);
        Gate::policy(Vendor::class, VendorPolicy::class);
        Gate::policy(BusinessAgreement::class, BusinessAgreementPolicy::class);
        Gate::policy(CashierSession::class, CashierSessionPolicy::class);
        Gate::policy(Ingredient::class, IngredientPolicy::class);
        Gate::policy(InventoryItem::class, InventoryItemPolicy::class);
        Gate::policy(Recipe::class, RecipePolicy::class);
        Gate::policy(StockTransfer::class, StockTransferPolicy::class);
        Gate::policy(StockCount::class, StockCountPolicy::class);
        Gate::policy(Supplier::class, SupplierPolicy::class);
        Gate::policy(PurchaseRequest::class, PurchaseRequestPolicy::class);
        Gate::policy(PurchaseOrder::class, PurchaseOrderPolicy::class);
        Gate::policy(GoodsReceipt::class, GoodsReceiptPolicy::class);
        Gate::policy(SupplierInvoice::class, SupplierInvoicePolicy::class);
        Gate::policy(ExpenseCategory::class, ExpenseCategoryPolicy::class);
        Gate::policy(Expense::class, ExpensePolicy::class);
        Gate::policy(CounterSettlement::class, CounterSettlementPolicy::class);
        Gate::policy(FinancialTransaction::class, FinancialTransactionPolicy::class);

        Gate::define('manage-counter-users', fn (User $user, Counter $counter): bool => $user->isCounterAdmin($counter));
        Gate::define('access-admin-console', fn (User $user): bool => $user->canAccessAdminConsole());
        Gate::define('manage-university-counters', fn (User $user): bool => $user->canAccessAdminConsole());
        Gate::define('manage-university-inventory', fn (User $user): bool => $user->canAccessAdminConsole());
        Gate::define('manage-university-purchasing', fn (User $user): bool => $user->canAccessAdminConsole());
        Gate::define('manage-university-finance', fn (User $user): bool => $user->canAccessAdminConsole());
        Gate::define('manage-counter-finance', fn (User $user, Counter $counter): bool => $user->can('create', [Expense::class, $counter]));
        Gate::define('view-counter-financials', fn (User $user, Counter $counter): bool => $user->can('viewAnyCounter', [FinancialTransaction::class, $counter]));
        Gate::define('manage-counter-inventory', fn (User $user, Counter $counter): bool => $user->can('adjust', [InventoryItem::class, $counter]));
        Gate::define('manage-counter-purchasing', fn (User $user, Counter $counter): bool => $user->can('create', [PurchaseOrder::class, $counter]));
        Gate::define('manage-counter-recipes', fn (User $user, Counter $counter): bool => $user->can('manage', [Recipe::class, $counter]));
        Gate::define('manage-vendors', fn (User $user): bool => $user->canAccessAdminConsole());
        Gate::define('approve-agreements', fn (User $user): bool => $user->isSuperAdmin());
        Gate::define('manage-platform-roles', fn (User $user): bool => $user->isSuperAdmin());
    }

    /**
     * Keep the dashboard's cached figures honest.
     *
     * Bound to model events rather than to the code that writes, so any path
     * that changes what the dashboard reports drops the cache with it.
     */
    protected function registerDashboardCacheInvalidation(): void
    {
        foreach (DashboardStatsInvalidator::models() as $model) {
            $model::observe(DashboardStatsInvalidator::class);
        }
    }

    /**
     * The admin sidebar is icon-only, so the pending-order count has to ride
     * along as a badge on the Orders icon. Resolved once per request here
     * rather than inline in the layout.
     *
     * The number comes from the cached status aggregate instead of its own
     * count: the dashboard has already asked for the same breakdown, and the
     * invalidator keeps both honest the moment an order changes status.
     */
    protected function shareAdminNavBadge(): void
    {
        View::composer('components.admin.layouts.app', function ($view): void {
            $pending = app(DashboardStats::class)
                ->byStatus()
                ->get('pending', ['orders' => 0, 'revenue' => 0.0]);

            $view->with('pendingNavCount', $pending['orders']);
        });
    }

    /**
     * The unread count behind the bell in the student navigation.
     *
     * Shared per request so the layout can render a badge without asking the
     * database a question, and skipped entirely for guests.
     */
    protected function shareUnreadNotificationCount(): void
    {
        View::composer('components.layouts.public', function ($view): void {
            $user = request()->user();

            $view->with(
                'unreadNotificationsCount',
                $user?->unreadNotifications()->count() ?? 0
            );
        });

        // The admin chrome carries the same bell, so it needs the same count.
        View::composer('components.admin.layouts.app', function ($view): void {
            $view->with(
                'adminUnreadCount',
                request()->user()?->unreadNotifications()->count() ?? 0
            );
        });
    }
}
