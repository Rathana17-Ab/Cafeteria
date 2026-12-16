<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\BusinessAgreementController as AdminBusinessAgreementController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CounterController as AdminCounterController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FinanceController as AdminFinanceController;
use App\Http\Controllers\Admin\IngredientController as AdminIngredientController;
use App\Http\Controllers\Admin\MenuItemController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SupplierController as AdminSupplierController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VendorController as AdminVendorController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\Counter\CashierSessionController as CounterCashierSessionController;
use App\Http\Controllers\Counter\DashboardController as CounterDashboardController;
use App\Http\Controllers\Counter\FinanceController as CounterFinanceController;
use App\Http\Controllers\Counter\InventoryController as CounterInventoryController;
use App\Http\Controllers\Counter\MenuItemController as CounterMenuItemController;
use App\Http\Controllers\Counter\OrderController as CounterOrderController;
use App\Http\Controllers\Counter\PurchasingController as CounterPurchasingController;
use App\Http\Controllers\Counter\RecipeController as CounterRecipeController;
use App\Http\Controllers\Counter\UserController as CounterUserController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\Vendor\AgreementController as VendorAgreementController;
use App\Http\Controllers\Vendor\DashboardController as VendorDashboardController;
use App\Http\Controllers\Vendor\FinanceController as VendorFinanceController;
use App\Http\Controllers\Vendor\InventoryController as VendorInventoryController;
use App\Http\Controllers\Vendor\PurchasingController as VendorPurchasingController;
use App\Http\Controllers\Vendor\UserController as VendorUserController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MenuController::class, 'index'])->name('menu.index');
Route::get('/category/{category}', [MenuController::class, 'show'])->name('menu.show');
Route::get('/stalls/{counter:slug}', [MenuController::class, 'counter'])->name('menu.counter');
Route::get('/pickup-board', [OrderController::class, 'pickupBoard'])->name('orders.pickup-board');
Route::get('/api/pickup-board', [OrderController::class, 'pickupBoardData'])->name('api.pickup-board');
Route::get('/help', [HelpController::class, 'index'])->name('help.index');

Route::middleware('guest')->group(function () {
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        $user = auth()->user();

        if ($user?->isSuperAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if ($user?->isUniversityManager()) {
            return redirect()->route('admin.vendors.index');
        }

        $vendor = $user?->activeVendors()->first();
        if ($vendor) {
            return redirect()->route('vendor.dashboard', $vendor);
        }

        return redirect()->route('menu.index');
    })->name('dashboard');

    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/promo', [CartController::class, 'applyPromo'])->name('cart.promo.apply');
    Route::delete('/cart/promo', [CartController::class, 'removePromo'])->name('cart.promo.remove');
    Route::post('/cart/points', [CartController::class, 'toggleBitePoints'])->name('cart.points.toggle');
    Route::post('/cart/{menuItem}', [CartController::class, 'add'])->name('cart.add');
    Route::put('/cart/{menuItem}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{menuItem}', [CartController::class, 'remove'])->name('cart.remove');
    Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');

    Route::post('/favorites/{menuItem}/toggle', [FavoriteController::class, 'toggle'])->name('favorites.toggle');
    Route::post('/menu-items/{menuItem}/reviews', [ReviewController::class, 'store'])->name('menu-items.reviews.store');

    Route::get('/wallet', [WalletController::class, 'index'])->name('wallet.index');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
    Route::delete('/notifications', [NotificationController::class, 'clearAll'])->name('notifications.clear-all');
    Route::get('/notifications/{notification}', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.mark-read');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store'])->name('push-subscriptions.store');
    Route::delete('/push-subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push-subscriptions.destroy');

    Route::get('/checkout', [OrderController::class, 'checkout'])->name('checkout');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/live', [OrderController::class, 'liveStatus'])->name('orders.live');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');

    Route::get('/payments/{payment}/khqr', [PaymentController::class, 'show'])->name('payments.khqr.show');
    Route::get('/payments/{payment}/status', [PaymentController::class, 'status'])->name('payments.khqr.status');
    Route::post('/payments/{payment}/simulate', [PaymentController::class, 'simulate'])->name('payments.khqr.simulate');
    Route::post('/payments/{payment}/cancel', [PaymentController::class, 'cancel'])->name('payments.khqr.cancel');

    // Counter Panel Routes
    Route::prefix('counter/{counter}')->middleware('counter:staff')->group(function () {
        Route::get('/', [CounterDashboardController::class, 'index'])->name('counter.dashboard');
        Route::patch('/status', [CounterDashboardController::class, 'updateStatus'])->name('counter.status.update')->middleware('counter:admin');
        Route::put('/settings', [CounterDashboardController::class, 'updateSettings'])->name('counter.settings.update')->middleware('counter:admin');
        Route::get('/menu-items', [CounterMenuItemController::class, 'index'])->name('counter.menu-items.index');
        Route::get('/menu-items/create', [CounterMenuItemController::class, 'create'])->name('counter.menu-items.create');
        Route::post('/menu-items', [CounterMenuItemController::class, 'store'])->name('counter.menu-items.store');
        Route::get('/menu-items/{menuItem}/edit', [CounterMenuItemController::class, 'edit'])->name('counter.menu-items.edit');
        Route::put('/menu-items/{menuItem}', [CounterMenuItemController::class, 'update'])->name('counter.menu-items.update');
        Route::delete('/menu-items/{menuItem}', [CounterMenuItemController::class, 'destroy'])->name('counter.menu-items.destroy');
        Route::post('/menu-items/{menuItem}/toggle', [CounterMenuItemController::class, 'toggleAvailability'])->name('counter.menu-items.toggle');

        Route::get('/orders', [CounterOrderController::class, 'index'])->name('counter.orders.index');
        Route::get('/orders/{order}', [CounterOrderController::class, 'show'])->name('counter.orders.show');
        Route::put('/orders/{order}/status', [CounterOrderController::class, 'updateStatus'])->name('counter.orders.update-status');
        Route::post('/orders/{order}/confirm-cash', [CounterOrderController::class, 'confirmCash'])->name('counter.orders.confirm-cash');

        Route::get('/cash-sessions', [CounterCashierSessionController::class, 'index'])->name('counter.cash-sessions.index');
        Route::post('/cash-sessions', [CounterCashierSessionController::class, 'store'])->name('counter.cash-sessions.store');
        Route::get('/cash-sessions/{cashierSession}', [CounterCashierSessionController::class, 'show'])->name('counter.cash-sessions.show');
        Route::post('/cash-sessions/{cashierSession}/movements', [CounterCashierSessionController::class, 'recordMovement'])->name('counter.cash-sessions.movements.store');
        Route::post('/cash-sessions/{cashierSession}/close', [CounterCashierSessionController::class, 'close'])->name('counter.cash-sessions.close');
        Route::post('/cash-sessions/{cashierSession}/approve', [CounterCashierSessionController::class, 'approve'])
            ->name('counter.cash-sessions.approve')
            ->middleware('counter:admin');

        Route::get('/inventory', [CounterInventoryController::class, 'index'])->name('counter.inventory.index');
        Route::post('/inventory/receive', [CounterInventoryController::class, 'receive'])->name('counter.inventory.receive');
        Route::post('/inventory/adjust', [CounterInventoryController::class, 'adjust'])->name('counter.inventory.adjust');
        Route::post('/inventory/transfer', [CounterInventoryController::class, 'transfer'])->name('counter.inventory.transfer');

        Route::get('/inventory/counts', [CounterInventoryController::class, 'countsIndex'])->name('counter.inventory.counts.index');
        Route::post('/inventory/counts', [CounterInventoryController::class, 'storeCount'])->name('counter.inventory.counts.store');
        Route::get('/inventory/counts/{stockCount}', [CounterInventoryController::class, 'showCount'])->name('counter.inventory.counts.show');
        Route::put('/inventory/counts/{stockCount}', [CounterInventoryController::class, 'updateCount'])->name('counter.inventory.counts.update');
        Route::post('/inventory/counts/{stockCount}/approve', [CounterInventoryController::class, 'approveCount'])
            ->name('counter.inventory.counts.approve')
            ->middleware('counter:admin');

        Route::get('/recipes', [CounterRecipeController::class, 'index'])->name('counter.recipes.index');
        Route::get('/menu-items/{menuItem}/recipe', [CounterRecipeController::class, 'edit'])->name('counter.recipes.edit');
        Route::put('/menu-items/{menuItem}/recipe', [CounterRecipeController::class, 'upsert'])->name('counter.recipes.upsert');
        Route::delete('/menu-items/{menuItem}/recipe', [CounterRecipeController::class, 'destroy'])->name('counter.recipes.destroy');

        Route::get('/purchasing', [CounterPurchasingController::class, 'index'])->name('counter.purchasing.index');
        Route::post('/purchasing/requests', [CounterPurchasingController::class, 'storeRequest'])->name('counter.purchasing.requests.store');
        Route::post('/purchasing/requests/{purchaseRequest}/submit', [CounterPurchasingController::class, 'submitRequest'])->name('counter.purchasing.requests.submit');
        Route::post('/purchasing/requests/{purchaseRequest}/approve', [CounterPurchasingController::class, 'approveRequest'])->name('counter.purchasing.requests.approve');
        Route::post('/purchasing/requests/{purchaseRequest}/reject', [CounterPurchasingController::class, 'rejectRequest'])->name('counter.purchasing.requests.reject');
        Route::post('/purchasing/requests/{purchaseRequest}/cancel', [CounterPurchasingController::class, 'cancelRequest'])->name('counter.purchasing.requests.cancel');
        Route::post('/purchasing/requests/{purchaseRequest}/convert', [CounterPurchasingController::class, 'convertRequest'])->name('counter.purchasing.requests.convert');

        Route::post('/purchasing/orders', [CounterPurchasingController::class, 'storeOrder'])->name('counter.purchasing.orders.store');
        Route::get('/purchasing/orders/{purchaseOrder}', [CounterPurchasingController::class, 'showOrder'])->name('counter.purchasing.orders.show');
        Route::post('/purchasing/orders/{purchaseOrder}/issue', [CounterPurchasingController::class, 'issueOrder'])->name('counter.purchasing.orders.issue');
        Route::post('/purchasing/orders/{purchaseOrder}/in-delivery', [CounterPurchasingController::class, 'markInDelivery'])->name('counter.purchasing.orders.in-delivery');
        Route::post('/purchasing/orders/{purchaseOrder}/receive', [CounterPurchasingController::class, 'receiveGoods'])->name('counter.purchasing.orders.receive');
        Route::post('/purchasing/orders/{purchaseOrder}/cancel', [CounterPurchasingController::class, 'cancelOrder'])->name('counter.purchasing.orders.cancel');

        Route::get('/purchasing/invoices', [CounterPurchasingController::class, 'invoicesIndex'])->name('counter.purchasing.invoices.index');
        Route::post('/purchasing/invoices', [CounterPurchasingController::class, 'storeInvoice'])->name('counter.purchasing.invoices.store');
        Route::get('/purchasing/invoices/{supplierInvoice}', [CounterPurchasingController::class, 'showInvoice'])->name('counter.purchasing.invoices.show');
        Route::post('/purchasing/invoices/{supplierInvoice}/pay', [CounterPurchasingController::class, 'recordPayment'])->name('counter.purchasing.invoices.pay');

        Route::get('/finance', [CounterFinanceController::class, 'index'])->name('counter.finance.index');
        Route::post('/finance/expenses', [CounterFinanceController::class, 'storeExpense'])->name('counter.finance.expenses.store');
        Route::post('/finance/expenses/{expense}/approve', [CounterFinanceController::class, 'approveExpense'])->name('counter.finance.expenses.approve');
        Route::post('/finance/expenses/{expense}/void', [CounterFinanceController::class, 'voidExpense'])->name('counter.finance.expenses.void');

        Route::get('/users', [CounterUserController::class, 'index'])->name('counter.users.index')->middleware('counter:admin');
        Route::post('/users', [CounterUserController::class, 'store'])->name('counter.users.store')->middleware('counter:admin');
        Route::put('/users/{user}/role', [CounterUserController::class, 'updateRole'])->name('counter.users.update-role')->middleware('counter:admin');
        Route::delete('/users/{user}', [CounterUserController::class, 'destroy'])->name('counter.users.destroy')->middleware('counter:admin');
    });
});

// Admin Routes
Route::prefix('admin')->middleware(['auth', 'verified', 'admin'])->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('analytics', [AnalyticsController::class, 'show'])->name('analytics');
    Route::get('search', SearchController::class)->name('search');
    Route::get('reports', [ReportController::class, 'index'])->name('reports');
    Route::get('reports/{format}', [ReportController::class, 'index'])
        ->whereIn('format', ['pdf', 'csv', 'xlsx'])
        ->name('reports.export');
    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::resource('menu-items', MenuItemController::class)->except(['show']);
    Route::post('menu-items/{menuItem}/toggle', [MenuItemController::class, 'toggleAvailability'])->name('menu-items.toggle');
    Route::resource('orders', AdminOrderController::class)->only(['index', 'show']);
    Route::put('orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.update-status');
    Route::post('orders/{order}/confirm-cash', [AdminOrderController::class, 'confirmCash'])->name('orders.confirm-cash');
    Route::resource('users', UserController::class)->only(['index', 'show']);
    Route::post('users/{user}/adjust-wallet', [UserController::class, 'adjustWallet'])->name('users.adjust-wallet');
    Route::post('users/{user}/toggle-admin', [UserController::class, 'toggleAdmin'])->name('users.toggle-admin');
    Route::post('users/{user}/university-role', [UserController::class, 'updateUniversityRole'])->name('users.university-role');
    Route::post('agreements/{agreement}/approve', [AdminBusinessAgreementController::class, 'approve'])->name('agreements.approve');
    Route::post('agreements/{agreement}/terminate', [AdminBusinessAgreementController::class, 'terminate'])->name('agreements.terminate');
    Route::resource('counters', AdminCounterController::class);
    Route::patch('counters/{counter}/status', [AdminCounterController::class, 'updateStatus'])->name('counters.status.update');
    Route::get('announcements', [AdminAnnouncementController::class, 'index'])->name('announcements.index');
    Route::post('announcements', [AdminAnnouncementController::class, 'store'])->name('announcements.store');
    Route::put('announcements/{announcement}', [AdminAnnouncementController::class, 'update'])->name('announcements.update');
    Route::post('announcements/{announcement}/publish', [AdminAnnouncementController::class, 'publish'])->name('announcements.publish');
    Route::post('announcements/{announcement}/unpublish', [AdminAnnouncementController::class, 'unpublish'])->name('announcements.unpublish');
    Route::delete('announcements/{announcement}', [AdminAnnouncementController::class, 'destroy'])->name('announcements.destroy');
});

// Shared University Management & Super Admin Routes (Vendors & Draft/Submitted Agreements)
Route::prefix('admin')->middleware(['auth', 'verified', 'university'])->name('admin.')->group(function () {
    Route::resource('vendors', AdminVendorController::class)->except(['destroy']);
    Route::post('vendors/{vendor}/users', [AdminVendorController::class, 'assignUser'])->name('vendors.users.assign');
    Route::delete('vendors/{vendor}/users/{user}', [AdminVendorController::class, 'removeUser'])->name('vendors.users.remove');

    Route::resource('agreements', AdminBusinessAgreementController::class)->except(['destroy']);
    Route::post('agreements/{agreement}/submit', [AdminBusinessAgreementController::class, 'submit'])->name('agreements.submit');

    Route::get('inventory', [AdminIngredientController::class, 'index'])->name('inventory.index');
    Route::get('inventory/ingredients/create', [AdminIngredientController::class, 'create'])->name('inventory.ingredients.create');
    Route::post('inventory/ingredients', [AdminIngredientController::class, 'store'])->name('inventory.ingredients.store');
    Route::get('inventory/ingredients/{ingredient}/edit', [AdminIngredientController::class, 'edit'])->name('inventory.ingredients.edit');
    Route::put('inventory/ingredients/{ingredient}', [AdminIngredientController::class, 'update'])->name('inventory.ingredients.update');

    Route::get('purchasing', [AdminSupplierController::class, 'index'])->name('purchasing.index');
    Route::get('purchasing/suppliers/create', [AdminSupplierController::class, 'create'])->name('purchasing.suppliers.create');
    Route::post('purchasing/suppliers', [AdminSupplierController::class, 'store'])->name('purchasing.suppliers.store');
    Route::get('purchasing/suppliers/{supplier}/edit', [AdminSupplierController::class, 'edit'])->name('purchasing.suppliers.edit');
    Route::put('purchasing/suppliers/{supplier}', [AdminSupplierController::class, 'update'])->name('purchasing.suppliers.update');

    Route::get('finance', [AdminFinanceController::class, 'index'])->name('finance.index');
    Route::post('finance/categories', [AdminFinanceController::class, 'storeCategory'])->name('finance.categories.store');
    Route::post('finance/expenses', [AdminFinanceController::class, 'storeExpense'])->name('finance.expenses.store');
    Route::post('finance/expenses/{expense}/approve', [AdminFinanceController::class, 'approveExpense'])->name('finance.expenses.approve');
    Route::post('finance/expenses/{expense}/void', [AdminFinanceController::class, 'voidExpense'])->name('finance.expenses.void');
    Route::get('finance/settlements', [AdminFinanceController::class, 'settlementsIndex'])->name('finance.settlements.index');
    Route::post('finance/settlements', [AdminFinanceController::class, 'generateSettlement'])->name('finance.settlements.generate');
    Route::get('finance/settlements/{settlement}', [AdminFinanceController::class, 'showSettlement'])->name('finance.settlements.show');
    Route::post('finance/settlements/{settlement}/finalize', [AdminFinanceController::class, 'finalizeSettlement'])->name('finance.settlements.finalize');
    Route::post('finance/settlements/{settlement}/void', [AdminFinanceController::class, 'voidSettlement'])->name('finance.settlements.void');
    Route::post('finance/settlements/{settlement}/payments', [AdminFinanceController::class, 'recordSettlementPayment'])->name('finance.settlements.payments.store');
});

// Tenant-Isolated Vendor Portal Routes
Route::prefix('vendor/{vendor:slug}')->middleware(['auth', 'verified', 'vendor:staff'])->name('vendor.')->group(function () {
    Route::get('/', VendorDashboardController::class)->name('dashboard');
    Route::get('/inventory', [VendorInventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory/ingredients', [VendorInventoryController::class, 'storeIngredient'])->name('inventory.ingredients.store');
    Route::get('/inventory/ingredients/{ingredient}/edit', [VendorInventoryController::class, 'editIngredient'])->name('inventory.ingredients.edit');
    Route::put('/inventory/ingredients/{ingredient}', [VendorInventoryController::class, 'updateIngredient'])->name('inventory.ingredients.update');
    Route::get('/purchasing', [VendorPurchasingController::class, 'index'])->name('purchasing.index');
    Route::post('/purchasing/suppliers', [VendorPurchasingController::class, 'storeSupplier'])->name('purchasing.suppliers.store');
    Route::get('/purchasing/suppliers/{supplier}/edit', [VendorPurchasingController::class, 'editSupplier'])->name('purchasing.suppliers.edit');
    Route::put('/purchasing/suppliers/{supplier}', [VendorPurchasingController::class, 'updateSupplier'])->name('purchasing.suppliers.update');

    Route::middleware('vendor:owner')->group(function () {
        Route::get('/finance', [VendorFinanceController::class, 'index'])->name('finance.index');
        Route::post('/finance/categories', [VendorFinanceController::class, 'storeCategory'])->name('finance.categories.store');
        Route::post('/finance/expenses', [VendorFinanceController::class, 'storeExpense'])->name('finance.expenses.store');
        Route::post('/finance/expenses/{expense}/void', [VendorFinanceController::class, 'voidExpense'])->name('finance.expenses.void');
        Route::get('/finance/settlements/{settlement}', [VendorFinanceController::class, 'showSettlement'])->name('finance.settlements.show');
        Route::get('/agreements', [VendorAgreementController::class, 'index'])->name('agreements.index');
        Route::get('/agreements/{agreement}', [VendorAgreementController::class, 'show'])->name('agreements.show');
        Route::get('/users', [VendorUserController::class, 'index'])->name('users.index');
        Route::post('/users', [VendorUserController::class, 'store'])->name('users.store');
        Route::delete('/users/{user}', [VendorUserController::class, 'destroy'])->name('users.destroy');
    });
});

require __DIR__.'/settings.php';
