<?php

namespace App\Support;

use App\Enums\AgreementStatus;
use App\Enums\OrderStatus;
use App\Models\BusinessAgreement;
use App\Models\Category;
use App\Models\Counter;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vendor;
use App\Services\DashboardStats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Resolves adaptive header context (breadcrumbs, live status badge,
 * search hint, and contextual quick action) from the active route and
 * cached aggregate stats.
 *
 * @phpstan-type AdminContext array{
 *     isDashboard: bool,
 *     heading: string,
 *     subText: ?string,
 *     liveDot: bool,
 *     crumbs: list<array{label: string, url: ?string}>,
 *     detector: array{text: string, tone: string, url: ?string},
 *     searchPlaceholder: string,
 *     action: ?array{label: string, url: string, kind: string, external: bool},
 *     routeName: string,
 * }
 */
final class AdminPageContext
{
    /**
     * Build context metadata for the current admin request.
     *
     * @return AdminContext
     */
    public static function resolve(Request $request, ?string $pageTitle = null): array
    {
        $routeName = (string) ($request->route()?->getName() ?? '');
        $firstName = trim((string) strtok((string) ($request->user()->name ?? 'Admin'), ' ')) ?: 'Admin';
        $dashboardStats = app(DashboardStats::class);
        $stats = $dashboardStats->summary($dashboardStats->byStatus());
        $dashboardUrl = ($request->user()?->isSuperAdmin() ?? false)
            ? route('admin.dashboard')
            : route('admin.vendors.index');

        if ($routeName === 'admin.dashboard') {
            return self::dashboardContext($firstName, $stats);
        }

        if (str_starts_with($routeName, 'admin.orders.')) {
            return self::ordersContext($request, $routeName, $stats, $dashboardUrl, $pageTitle);
        }

        if (str_starts_with($routeName, 'admin.menu-items.')) {
            return self::menuItemsContext($request, $routeName, $stats, $dashboardUrl, $pageTitle);
        }

        if (str_starts_with($routeName, 'admin.categories.')) {
            return self::categoriesContext($request, $routeName, $stats, $dashboardUrl, $pageTitle);
        }

        if (str_starts_with($routeName, 'admin.counters.')) {
            return self::countersContext($request, $routeName, $stats, $dashboardUrl, $pageTitle);
        }

        if (str_starts_with($routeName, 'admin.vendors.')) {
            return self::vendorsContext($request, $routeName, $dashboardUrl, $pageTitle);
        }

        if (str_starts_with($routeName, 'admin.agreements.')) {
            return self::agreementsContext($request, $routeName, $dashboardUrl, $pageTitle);
        }

        if (str_starts_with($routeName, 'admin.inventory.')) {
            return self::inventoryContext($request, $routeName, $dashboardUrl, $pageTitle);
        }

        if (str_starts_with($routeName, 'admin.purchasing.')) {
            return self::purchasingContext($request, $routeName, $dashboardUrl, $pageTitle);
        }

        if (str_starts_with($routeName, 'admin.finance.')) {
            return self::financeContext($request, $routeName, $dashboardUrl, $pageTitle);
        }

        if ($routeName === 'admin.reports' || $routeName === 'admin.reports.export' || $routeName === 'admin.analytics') {
            return [
                'isDashboard' => false,
                'heading' => $pageTitle ?: 'Reports & Analytics',
                'subText' => null,
                'liveDot' => false,
                'crumbs' => [
                    ['label' => 'Cafeteria', 'url' => $dashboardUrl],
                    ['label' => 'Reports', 'url' => null],
                ],
                'detector' => [
                    'text' => number_format((int) ($stats['today_orders'] ?? 0)).' orders today',
                    'tone' => 'indigo',
                    'url' => null,
                ],
                'searchPlaceholder' => 'Search revenue, peaks, dishes...',
                'action' => Route::has('admin.reports.export') ? [
                    'label' => 'Export CSV',
                    'url' => route('admin.reports.export', 'csv'),
                    'kind' => 'export',
                    'external' => false,
                ] : null,
                'routeName' => $routeName,
            ];
        }

        if (str_starts_with($routeName, 'admin.users.')) {
            return self::usersContext($request, $routeName, $stats, $dashboardUrl, $pageTitle);
        }

        if (str_starts_with($routeName, 'admin.announcements.')) {
            return self::announcementsContext($routeName, $dashboardUrl, $pageTitle);
        }

        if (in_array($routeName, ['profile.edit', 'security.edit', 'notifications.settings', 'appearance.edit', 'two-factor.show'], true)) {
            return self::settingsContext($routeName, $dashboardUrl, $pageTitle);
        }

        if ($routeName === 'admin.search') {
            $query = trim((string) $request->query('q', ''));

            return [
                'isDashboard' => false,
                'heading' => $pageTitle ?: 'Search',
                'subText' => null,
                'liveDot' => false,
                'crumbs' => [
                    ['label' => 'Cafeteria', 'url' => $dashboardUrl],
                    ['label' => 'Search', 'url' => null],
                ],
                'detector' => [
                    'text' => $query !== '' ? 'Filter: '.$query : 'Global Index',
                    'tone' => 'indigo',
                    'url' => null,
                ],
                'searchPlaceholder' => 'Search across orders, dishes, users...',
                'action' => [
                    'label' => 'Dashboard',
                    'url' => $dashboardUrl,
                    'kind' => 'back',
                    'external' => false,
                ],
                'routeName' => $routeName,
            ];
        }

        $fallbackSection = $pageTitle ?: 'Workspace';

        return [
            'isDashboard' => false,
            'heading' => $fallbackSection,
            'subText' => null,
            'liveDot' => false,
            'crumbs' => [
                ['label' => 'Cafeteria', 'url' => $dashboardUrl],
                ['label' => $fallbackSection, 'url' => null],
            ],
            'detector' => [
                'text' => now()->format('D, M j'),
                'tone' => 'neutral',
                'url' => null,
            ],
            'searchPlaceholder' => 'Search orders, dishes, users...',
            'action' => null,
            'routeName' => $routeName,
        ];
    }

    /**
     * @param  array<string, int|float>  $stats
     * @return AdminContext
     */
    private static function dashboardContext(string $firstName, array $stats): array
    {
        $pending = (int) ($stats['pending_orders'] ?? 0);
        $preparing = (int) ($stats['preparing_orders'] ?? 0);
        $ready = (int) ($stats['ready_orders'] ?? 0);
        $activeQueue = $pending + $preparing + $ready;

        $tone = $pending > 0 ? 'amber' : ($activeQueue > 0 ? 'indigo' : 'emerald');
        $text = $activeQueue > 0
            ? number_format($activeQueue).' active queue'
            : 'Queue clear';

        return [
            'isDashboard' => true,
            'heading' => 'Welcome, '.$firstName.'!',
            'subText' => 'Live Operations • '.now()->format('D, M j'),
            'liveDot' => true,
            'crumbs' => [],
            'detector' => [
                'text' => $text,
                'tone' => $tone,
                'url' => route('admin.orders.index'),
            ],
            'searchPlaceholder' => 'Search orders, dishes, users...',
            'action' => [
                'label' => 'Add Dish',
                'url' => route('admin.menu-items.index', ['create' => 1]),
                'kind' => 'add',
                'external' => false,
            ],
            'routeName' => 'admin.dashboard',
        ];
    }

    /**
     * @param  array<string, int|float>  $stats
     * @return AdminContext
     */
    private static function ordersContext(
        Request $request,
        string $routeName,
        array $stats,
        string $dashboardUrl,
        ?string $pageTitle
    ): array {
        $indexUrl = route('admin.orders.index');
        $order = $request->route('order');

        if ($routeName === 'admin.orders.show' && $order instanceof Order) {
            $status = $order->status;
            $tone = match ($status) {
                OrderStatus::Pending => 'amber',
                OrderStatus::Preparing => 'indigo',
                OrderStatus::Ready, OrderStatus::Completed => 'emerald',
                OrderStatus::Cancelled => 'rose',
            };
            $statusValue = $status->value;
            $ref = $order->reference_no ? '#'.$order->reference_no : '#'.$order->id;

            return [
                'isDashboard' => false,
                'heading' => $pageTitle ?: 'Order '.$ref,
                'subText' => null,
                'liveDot' => $status->isInFlight(),
                'crumbs' => [
                    ['label' => 'Cafeteria', 'url' => $dashboardUrl],
                    ['label' => 'Orders', 'url' => $indexUrl],
                    ['label' => $ref, 'url' => null],
                ],
                'detector' => [
                    'text' => ucfirst($statusValue),
                    'tone' => $tone,
                    'url' => null,
                ],
                'searchPlaceholder' => 'Search order #, customer, counter...',
                'action' => [
                    'label' => 'All Orders',
                    'url' => $indexUrl,
                    'kind' => 'back',
                    'external' => false,
                ],
                'routeName' => $routeName,
            ];
        }

        $pending = (int) ($stats['pending_orders'] ?? 0);
        $preparing = (int) ($stats['preparing_orders'] ?? 0);
        $ready = (int) ($stats['ready_orders'] ?? 0);
        $activeQueue = $pending + $preparing + $ready;

        return [
            'isDashboard' => false,
            'heading' => $pageTitle ?: 'Orders',
            'subText' => null,
            'liveDot' => $activeQueue > 0,
            'crumbs' => [
                ['label' => 'Cafeteria', 'url' => $dashboardUrl],
                ['label' => 'Orders', 'url' => null],
            ],
            'detector' => [
                'text' => $activeQueue > 0
                    ? $pending.' pending • '.$preparing.' prep'
                    : number_format((int) ($stats['total_orders'] ?? 0)).' lifetime',
                'tone' => $pending > 0 ? 'amber' : ($activeQueue > 0 ? 'indigo' : 'emerald'),
                'url' => null,
            ],
            'searchPlaceholder' => 'Search order #, customer, counter...',
            'action' => Route::has('orders.pickup-board') ? [
                'label' => 'Pickup Board',
                'url' => route('orders.pickup-board'),
                'kind' => 'board',
                'external' => true,
            ] : null,
            'routeName' => $routeName,
        ];
    }

    /**
     * @param  array<string, int|float>  $stats
     * @return AdminContext
     */
    private static function menuItemsContext(
        Request $request,
        string $routeName,
        array $stats,
        string $dashboardUrl,
        ?string $pageTitle
    ): array {
        $indexUrl = route('admin.menu-items.index');
        $item = $request->route('menu_item');
        $isDetail = $routeName !== 'admin.menu-items.index';

        if ($item instanceof MenuItem) {
            $crumbs = [
                ['label' => 'Cafeteria', 'url' => $dashboardUrl],
                ['label' => 'Menu Items', 'url' => $indexUrl],
                ['label' => $item->name, 'url' => null],
            ];
            $detector = [
                'text' => $item->is_available ? 'In Stock' : 'Out of Stock',
                'tone' => $item->is_available ? 'emerald' : 'amber',
                'url' => null,
            ];
        } else {
            $available = (int) ($stats['available_items'] ?? 0);
            $total = (int) ($stats['total_menu_items'] ?? 0);
            $crumbs = [
                ['label' => 'Cafeteria', 'url' => $dashboardUrl],
                ['label' => 'Menu Items', 'url' => $isDetail ? $indexUrl : null],
            ];
            if ($routeName === 'admin.menu-items.create') {
                $crumbs[] = ['label' => 'New Dish', 'url' => null];
            }
            $detector = [
                'text' => $available.' / '.$total.' live',
                'tone' => $total > 0 && $available === $total ? 'emerald' : 'indigo',
                'url' => null,
            ];
        }

        return [
            'isDashboard' => false,
            'heading' => $pageTitle ?: 'Menu Items',
            'subText' => null,
            'liveDot' => false,
            'crumbs' => $crumbs,
            'detector' => $detector,
            'searchPlaceholder' => 'Search dishes, price, category...',
            'action' => $isDetail
                ? ['label' => 'All Dishes', 'url' => $indexUrl, 'kind' => 'back', 'external' => false]
                : ['label' => 'Add Dish', 'url' => route('admin.menu-items.create'), 'kind' => 'add', 'external' => false],
            'routeName' => $routeName,
        ];
    }

    /**
     * @param  array<string, int|float>  $stats
     * @return AdminContext
     */
    private static function categoriesContext(
        Request $request,
        string $routeName,
        array $stats,
        string $dashboardUrl,
        ?string $pageTitle
    ): array {
        $indexUrl = route('admin.categories.index');
        $category = $request->route('category');
        $isDetail = $routeName !== 'admin.categories.index';

        $crumbs = [
            ['label' => 'Cafeteria', 'url' => $dashboardUrl],
            ['label' => 'Categories', 'url' => $isDetail ? $indexUrl : null],
        ];
        if ($category instanceof Category) {
            $crumbs[] = ['label' => $category->name, 'url' => null];
        } elseif ($routeName === 'admin.categories.create') {
            $crumbs[] = ['label' => 'Create', 'url' => null];
        }

        return [
            'isDashboard' => false,
            'heading' => $pageTitle ?: 'Categories',
            'subText' => null,
            'liveDot' => false,
            'crumbs' => $crumbs,
            'detector' => [
                'text' => number_format((int) ($stats['total_categories'] ?? 0)).' categories',
                'tone' => 'indigo',
                'url' => null,
            ],
            'searchPlaceholder' => 'Search categories...',
            'action' => $isDetail
                ? ['label' => 'All Categories', 'url' => $indexUrl, 'kind' => 'back', 'external' => false]
                : ['label' => 'New Category', 'url' => route('admin.categories.create'), 'kind' => 'add', 'external' => false],
            'routeName' => $routeName,
        ];
    }

    /**
     * @param  array<string, int|float>  $stats
     * @return AdminContext
     */
    private static function countersContext(
        Request $request,
        string $routeName,
        array $stats,
        string $dashboardUrl,
        ?string $pageTitle
    ): array {
        $indexUrl = route('admin.counters.index');
        $counter = $request->route('counter');
        $isDetail = $routeName !== 'admin.counters.index';

        if ($counter instanceof Counter) {
            $status = strtolower((string) ($counter->status ?: 'active'));
            $crumbs = [
                ['label' => 'Cafeteria', 'url' => $dashboardUrl],
                ['label' => 'Counters', 'url' => $indexUrl],
                ['label' => $counter->name, 'url' => null],
            ];
            $detector = [
                'text' => ucfirst($status),
                'tone' => $status === 'active' ? 'emerald' : ($status === 'busy' ? 'amber' : 'neutral'),
                'url' => null,
            ];
        } else {
            $active = (int) ($stats['active_counters'] ?? 0);
            $total = (int) ($stats['total_counters'] ?? 0);
            $crumbs = [
                ['label' => 'Cafeteria', 'url' => $dashboardUrl],
                ['label' => 'Counters', 'url' => $isDetail ? $indexUrl : null],
            ];
            if ($routeName === 'admin.counters.create') {
                $crumbs[] = ['label' => 'New Counter', 'url' => null];
            }
            $detector = [
                'text' => $active.' / '.$total.' online',
                'tone' => $active > 0 ? 'emerald' : 'neutral',
                'url' => null,
            ];
        }

        return [
            'isDashboard' => false,
            'heading' => $pageTitle ?: 'Counters',
            'subText' => null,
            'liveDot' => true,
            'crumbs' => $crumbs,
            'detector' => $detector,
            'searchPlaceholder' => 'Search counters & stations...',
            'action' => $isDetail
                ? ['label' => 'All Counters', 'url' => $indexUrl, 'kind' => 'back', 'external' => false]
                : ['label' => 'Add Counter', 'url' => route('admin.counters.create'), 'kind' => 'add', 'external' => false],
            'routeName' => $routeName,
        ];
    }

    /**
     * @param  array<string, int|float>  $stats
     * @return AdminContext
     */
    private static function usersContext(
        Request $request,
        string $routeName,
        array $stats,
        string $dashboardUrl,
        ?string $pageTitle
    ): array {
        $indexUrl = route('admin.users.index');
        $user = $request->route('user');

        if ($routeName === 'admin.users.show' && $user instanceof User) {
            return [
                'isDashboard' => false,
                'heading' => $pageTitle ?: $user->name,
                'subText' => null,
                'liveDot' => false,
                'crumbs' => [
                    ['label' => 'Cafeteria', 'url' => $dashboardUrl],
                    ['label' => 'Users', 'url' => $indexUrl],
                    ['label' => $user->name, 'url' => null],
                ],
                'detector' => [
                    'text' => $user->is_admin ? 'Administrator' : 'Member',
                    'tone' => $user->is_admin ? 'indigo' : 'emerald',
                    'url' => null,
                ],
                'searchPlaceholder' => 'Search users, emails, IDs...',
                'action' => [
                    'label' => 'All Users',
                    'url' => $indexUrl,
                    'kind' => 'back',
                    'external' => false,
                ],
                'routeName' => $routeName,
            ];
        }

        return [
            'isDashboard' => false,
            'heading' => $pageTitle ?: 'Users',
            'subText' => null,
            'liveDot' => false,
            'crumbs' => [
                ['label' => 'Cafeteria', 'url' => $dashboardUrl],
                ['label' => 'Users', 'url' => null],
            ],
            'detector' => [
                'text' => number_format((int) ($stats['total_users'] ?? 0)).' accounts',
                'tone' => 'indigo',
                'url' => null,
            ],
            'searchPlaceholder' => 'Search users, emails, IDs...',
            'action' => null,
            'routeName' => $routeName,
        ];
    }

    /**
     * @return array{
     *     isDashboard: bool,
     *     heading: string,
     *     subText: ?string,
     *     liveDot: bool,
     *     crumbs: list<array{label: string, url: ?string}>,
     *     detector: array{text: string, tone: string, url: ?string},
     *     searchPlaceholder: string,
     *     action: ?array{label: string, url: string, kind: string, external: bool},
     *     routeName: string,
     * }
     */
    private static function vendorsContext(
        Request $request,
        string $routeName,
        string $dashboardUrl,
        ?string $pageTitle,
    ): array {
        $indexUrl = route('admin.vendors.index');
        $vendor = $request->route('vendor');
        $isDetail = $routeName !== 'admin.vendors.index';

        if ($vendor instanceof Vendor) {
            $crumbs = [
                ['label' => 'Cafeteria', 'url' => $dashboardUrl],
                ['label' => 'Vendors', 'url' => $indexUrl],
                ['label' => $vendor->name, 'url' => null],
            ];
            $detector = [
                'text' => $vendor->status->label(),
                'tone' => $vendor->isActive() ? 'emerald' : 'amber',
                'url' => null,
            ];
        } else {
            $crumbs = [
                ['label' => 'Cafeteria', 'url' => $dashboardUrl],
                ['label' => 'Vendors', 'url' => $isDetail ? $indexUrl : null],
            ];
            if ($routeName === 'admin.vendors.create') {
                $crumbs[] = ['label' => 'New Vendor', 'url' => null];
            }
            $detector = [
                'text' => 'Concessions',
                'tone' => 'indigo',
                'url' => null,
            ];
        }

        return [
            'isDashboard' => false,
            'heading' => $pageTitle ?: 'Vendors',
            'subText' => null,
            'liveDot' => false,
            'crumbs' => $crumbs,
            'detector' => $detector,
            'searchPlaceholder' => 'Search vendors, contacts, slugs...',
            'action' => $isDetail
                ? ['label' => 'All Vendors', 'url' => $indexUrl, 'kind' => 'back', 'external' => false]
                : ['label' => 'New Vendor', 'url' => route('admin.vendors.create'), 'kind' => 'add', 'external' => false],
            'routeName' => $routeName,
        ];
    }

    /**
     * @return array{
     *     isDashboard: bool,
     *     heading: string,
     *     subText: ?string,
     *     liveDot: bool,
     *     crumbs: list<array{label: string, url: ?string}>,
     *     detector: array{text: string, tone: string, url: ?string},
     *     searchPlaceholder: string,
     *     action: ?array{label: string, url: string, kind: string, external: bool},
     *     routeName: string,
     * }
     */
    private static function agreementsContext(
        Request $request,
        string $routeName,
        string $dashboardUrl,
        ?string $pageTitle,
    ): array {
        $indexUrl = route('admin.agreements.index');
        $agreement = $request->route('agreement');
        $isDetail = $routeName !== 'admin.agreements.index';

        if ($agreement instanceof BusinessAgreement) {
            $crumbs = [
                ['label' => 'Cafeteria', 'url' => $dashboardUrl],
                ['label' => 'Agreements', 'url' => $indexUrl],
                ['label' => $agreement->agreement_code, 'url' => null],
            ];
            $tone = match ($agreement->status) {
                AgreementStatus::Active => 'emerald',
                AgreementStatus::PendingApproval, AgreementStatus::Draft => 'amber',
                AgreementStatus::Terminated => 'rose',
                default => 'neutral',
            };
            $detector = [
                'text' => $agreement->status->label(),
                'tone' => $tone,
                'url' => null,
            ];
        } else {
            $crumbs = [
                ['label' => 'Cafeteria', 'url' => $dashboardUrl],
                ['label' => 'Agreements', 'url' => $isDetail ? $indexUrl : null],
            ];
            if ($routeName === 'admin.agreements.create') {
                $crumbs[] = ['label' => 'New Agreement', 'url' => null];
            }
            $detector = [
                'text' => 'Contracts',
                'tone' => 'indigo',
                'url' => null,
            ];
        }

        return [
            'isDashboard' => false,
            'heading' => $pageTitle ?: 'Business Agreements',
            'subText' => null,
            'liveDot' => false,
            'crumbs' => $crumbs,
            'detector' => $detector,
            'searchPlaceholder' => 'Search agreement codes, titles...',
            'action' => $isDetail
                ? ['label' => 'All Agreements', 'url' => $indexUrl, 'kind' => 'back', 'external' => false]
                : ['label' => 'New Agreement', 'url' => route('admin.agreements.create'), 'kind' => 'add', 'external' => false],
            'routeName' => $routeName,
        ];
    }

    /**
     * @return array{
     *     isDashboard: bool,
     *     heading: string,
     *     subText: ?string,
     *     liveDot: bool,
     *     crumbs: list<array{label: string, url: ?string}>,
     *     detector: array{text: string, tone: string, url: ?string},
     *     searchPlaceholder: string,
     *     action: ?array{label: string, url: string, kind: string, external: bool},
     *     routeName: string,
     * }
     */
    private static function inventoryContext(
        Request $request,
        string $routeName,
        string $dashboardUrl,
        ?string $pageTitle,
    ): array {
        $indexUrl = route('admin.inventory.index');
        $ingredient = $request->route('ingredient');
        $isDetail = $routeName !== 'admin.inventory.index';

        $crumbs = [
            ['label' => 'Cafeteria', 'url' => $dashboardUrl],
            ['label' => 'Inventory', 'url' => $isDetail ? $indexUrl : null],
        ];
        if ($routeName === 'admin.inventory.ingredients.create') {
            $crumbs[] = ['label' => 'New Ingredient', 'url' => null];
        } elseif ($ingredient instanceof Ingredient) {
            $crumbs[] = ['label' => $ingredient->sku, 'url' => null];
        }

        return [
            'isDashboard' => false,
            'heading' => $pageTitle ?: 'University Inventory',
            'subText' => null,
            'liveDot' => false,
            'crumbs' => $crumbs,
            'detector' => [
                'text' => 'Stock Control',
                'tone' => 'indigo',
                'url' => null,
            ],
            'searchPlaceholder' => 'Search ingredients by name, SKU, or category...',
            'action' => $isDetail
                ? ['label' => 'Inventory Catalog', 'url' => $indexUrl, 'kind' => 'back', 'external' => false]
                : ['label' => 'New Ingredient', 'url' => route('admin.inventory.ingredients.create'), 'kind' => 'add', 'external' => false],
            'routeName' => $routeName,
        ];
    }

    /**
     * @return array{
     *     isDashboard: bool,
     *     heading: string,
     *     subText: ?string,
     *     liveDot: bool,
     *     crumbs: list<array{label: string, url: ?string}>,
     *     detector: array{text: string, tone: string, url: ?string},
     *     searchPlaceholder: string,
     *     action: ?array{label: string, url: string, kind: string, external: bool},
     *     routeName: string,
     * }
     */
    private static function purchasingContext(
        Request $request,
        string $routeName,
        string $dashboardUrl,
        ?string $pageTitle,
    ): array {
        $indexUrl = route('admin.purchasing.index');
        $supplier = $request->route('supplier');
        $isDetail = $routeName !== 'admin.purchasing.index';

        $crumbs = [
            ['label' => 'Cafeteria', 'url' => $dashboardUrl],
            ['label' => 'Purchasing', 'url' => $isDetail ? $indexUrl : null],
        ];
        if ($routeName === 'admin.purchasing.suppliers.create') {
            $crumbs[] = ['label' => 'New Supplier', 'url' => null];
        } elseif ($supplier instanceof Supplier) {
            $crumbs[] = ['label' => $supplier->supplier_code, 'url' => null];
        }

        return [
            'isDashboard' => false,
            'heading' => $pageTitle ?: 'Purchasing & Suppliers',
            'subText' => null,
            'liveDot' => false,
            'crumbs' => $crumbs,
            'detector' => [
                'text' => 'Procurement & AP',
                'tone' => 'indigo',
                'url' => null,
            ],
            'searchPlaceholder' => 'Search suppliers by name, code, or contact...',
            'action' => $isDetail
                ? ['label' => 'All Suppliers', 'url' => $indexUrl, 'kind' => 'back', 'external' => false]
                : ['label' => 'New Supplier', 'url' => route('admin.purchasing.suppliers.create'), 'kind' => 'add', 'external' => false],
            'routeName' => $routeName,
        ];
    }

    /**
     * @return array{
     *     isDashboard: bool,
     *     heading: string,
     *     subText: ?string,
     *     liveDot: bool,
     *     crumbs: list<array{label: string, url: ?string}>,
     *     detector: array{text: string, tone: string, url: ?string},
     *     searchPlaceholder: string,
     *     action: ?array{label: string, url: string, kind: string, external: bool},
     *     routeName: string,
     * }
     */
    private static function financeContext(
        Request $request,
        string $routeName,
        string $dashboardUrl,
        ?string $pageTitle,
    ): array {
        $indexUrl = route('admin.finance.index');
        $settlementsUrl = route('admin.finance.settlements.index');
        $isSettlements = str_starts_with($routeName, 'admin.finance.settlements.');
        $settlement = $request->route('settlement');

        $crumbs = [
            ['label' => 'Cafeteria', 'url' => $dashboardUrl],
            ['label' => 'Finance', 'url' => $isSettlements ? $indexUrl : null],
        ];

        if ($isSettlements) {
            $isDetail = $routeName === 'admin.finance.settlements.show' && $settlement !== null;
            $crumbs[] = ['label' => 'Settlements', 'url' => $isDetail ? $settlementsUrl : null];
            if ($isDetail && method_exists($settlement, 'getAttribute')) {
                $crumbs[] = ['label' => (string) $settlement->getAttribute('settlement_code'), 'url' => null];
            }
        }

        return [
            'isDashboard' => false,
            'heading' => $pageTitle ?: ($isSettlements ? 'Vendor Settlements' : 'Financial Management'),
            'subText' => null,
            'liveDot' => false,
            'crumbs' => $crumbs,
            'detector' => [
                'text' => $isSettlements ? 'Vendor Settlements' : 'Accounting & P&L',
                'tone' => 'indigo',
                'url' => $isSettlements ? $indexUrl : $settlementsUrl,
            ],
            'searchPlaceholder' => 'Search transactions, expenses, or settlements...',
            'action' => $isSettlements
                ? ['label' => 'Finance Overview', 'url' => $indexUrl, 'kind' => 'back', 'external' => false]
                : ['label' => 'Vendor Settlements', 'url' => $settlementsUrl, 'kind' => 'external', 'external' => false],
            'routeName' => $routeName,
        ];
    }

    /**
     * @return array{
     *     isDashboard: bool,
     *     heading: string,
     *     subText: ?string,
     *     liveDot: bool,
     *     crumbs: list<array{label: string, url: ?string}>,
     *     detector: array{text: string, tone: string, url: ?string},
     *     searchPlaceholder: string,
     *     action: ?array{label: string, url: string, kind: string, external: bool},
     *     routeName: string,
     * }
     */
    private static function announcementsContext(
        string $routeName,
        string $dashboardUrl,
        ?string $pageTitle,
    ): array {
        return [
            'isDashboard' => false,
            'heading' => $pageTitle ?: 'University Announcements',
            'subText' => null,
            'liveDot' => false,
            'crumbs' => [
                ['label' => 'Cafeteria', 'url' => $dashboardUrl],
                ['label' => 'Announcements', 'url' => null],
            ],
            'detector' => [
                'text' => 'Broadcast Hub',
                'tone' => 'indigo',
                'url' => null,
            ],
            'searchPlaceholder' => 'Search notices, orders, users...',
            'action' => [
                'label' => 'Dashboard',
                'url' => $dashboardUrl,
                'kind' => 'back',
                'external' => false,
            ],
            'routeName' => $routeName,
        ];
    }

    /**
     * @return array{
     *     isDashboard: bool,
     *     heading: string,
     *     subText: ?string,
     *     liveDot: bool,
     *     crumbs: list<array{label: string, url: ?string}>,
     *     detector: array{text: string, tone: string, url: ?string},
     *     searchPlaceholder: string,
     *     action: ?array{label: string, url: string, kind: string, external: bool},
     *     routeName: string,
     * }
     */
    private static function settingsContext(
        string $routeName,
        string $dashboardUrl,
        ?string $pageTitle,
    ): array {
        $section = match ($routeName) {
            'profile.edit' => 'Profile',
            'security.edit', 'two-factor.show' => 'Security',
            'notifications.settings' => 'Notifications',
            'appearance.edit' => 'Appearance',
            default => 'Preferences',
        };

        return [
            'isDashboard' => false,
            'heading' => $pageTitle ?: 'Account Settings',
            'subText' => null,
            'liveDot' => false,
            'crumbs' => [
                ['label' => 'Cafeteria', 'url' => $dashboardUrl],
                ['label' => 'Settings', 'url' => route('profile.edit')],
                ['label' => $section, 'url' => null],
            ],
            'detector' => [
                'text' => 'Account Preferences',
                'tone' => 'indigo',
                'url' => null,
            ],
            'searchPlaceholder' => 'Search orders, dishes, users...',
            'action' => [
                'label' => 'Dashboard',
                'url' => $dashboardUrl,
                'kind' => 'back',
                'external' => false,
            ],
            'routeName' => $routeName,
        ];
    }
}
