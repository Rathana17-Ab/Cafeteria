# 🍽️ Cafeteria Management System — Build Plan

> **Purpose:** This document is the full system blueprint for building a University Cafeteria Management System using Laravel. Use this as the starting plan and follow each section in order.

---

## 📌 Project Overview

| Field | Detail |
|---|---|
| **Project Name** | University Cafeteria Management System |
| **Framework** | Laravel 13 (PHP 8.4) |
| **Database** | MySQL |
| **Frontend** | Blade + Bootstrap 5 |
| **Auth** | Laravel Breeze (Session-based) |
| **Real-time** | Laravel Echo + Pusher (Order Status) |
| **Roles** | Super Admin, Admin, Counter Staff, Student |

---

## 👥 User Roles & Permissions

```
Super Admin  → Full access to everything
Admin        → Manage menu, orders, users, reports, counters
Counter      → View & update orders assigned to their counter only
Student      → Browse menu, place orders, manage wallet, view history
Guest        → View menu only (cannot order)
```

### Permission Table

| Feature | Super Admin | Admin | Counter | Student |
|---|---|---|---|---|
| Manage Menu | ✅ | ✅ | ❌ | ❌ |
| Manage Users | ✅ | ✅ | ❌ | ❌ |
| Manage Counters | ✅ | ✅ | ❌ | ❌ |
| View All Orders | ✅ | ✅ | ❌ | ❌ |
| Update Order Status | ✅ | ✅ | ✅ | ❌ |
| Place Order | ❌ | ❌ | ❌ | ✅ |
| Top Up Wallet | ✅ | ✅ | ❌ | ❌ |
| View Own Wallet | ❌ | ❌ | ❌ | ✅ |
| View Dashboard | ✅ | ✅ | ❌ | ❌ |
| View Reports | ✅ | ✅ | ❌ | ❌ |

---

## 🗃️ Database Schema

### Table: `users`
```sql
id, name, email, password, role (admin|counter|student),
wallet_balance (decimal), avatar, phone, remember_token,
created_at, updated_at
```

### Table: `categories`
```sql
id, name, slug, image, is_active (boolean),
sort_order, created_at, updated_at
```

### Table: `menu_items`
```sql
id, category_id (FK), name, description, price (decimal),
image, is_available (boolean), preparation_time (minutes),
sort_order, created_at, updated_at
```

### Table: `counters`
```sql
id, name, description, location, is_active (boolean),
assigned_user_id (FK → users), created_at, updated_at
```

### Table: `orders`
```sql
id, user_id (FK), counter_id (FK), reference_no (unique),
status (pending|preparing|ready|completed|cancelled),
total_amount (decimal), notes, created_at, updated_at
```

### Table: `order_items`
```sql
id, order_id (FK), menu_item_id (FK), quantity,
unit_price (decimal), subtotal (decimal), created_at, updated_at
```

### Table: `wallet_transactions`
```sql
id, user_id (FK), type (credit|debit), amount (decimal),
balance_before, balance_after, reference, description,
created_at, updated_at
```

### Table: `notifications` (Laravel default)
```sql
id, type, notifiable_type, notifiable_id,
data (json), read_at, created_at, updated_at
```

---

## 🔄 Order Flow (Step by Step)

```
1. Student opens App → Browses Menu by Category
         ↓
2. Student adds items to Cart → Reviews Order
         ↓
3. Student confirms Order → System checks Wallet Balance
         ↓
   [Balance OK?]
   YES → Deduct Wallet → Create Order (status: pending)
   NO  → Show Error "Insufficient Balance" → Stop
         ↓
4. Order appears on Counter Screen (real-time)
         ↓
5. Counter Staff sees Order → Starts preparing
   → Changes status: pending → preparing
         ↓
6. Food is ready → Counter changes status: preparing → ready
   → Student receives Notification: "Your order #XXX is Ready!"
         ↓
7. Student collects food at Counter
         ↓
8. Counter marks: ready → completed
         ↓
9. Order archived in history. Wallet transaction recorded.
```

---

## 📁 Laravel File Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   │   ├── DashboardController.php
│   │   │   ├── CategoryController.php
│   │   │   ├── MenuItemController.php
│   │   │   ├── OrderController.php
│   │   │   ├── CounterController.php
│   │   │   ├── UserController.php
│   │   │   └── ReportController.php
│   │   ├── Counter/
│   │   │   └── OrderController.php
│   │   ├── Student/
│   │   │   ├── MenuController.php
│   │   │   ├── OrderController.php
│   │   │   └── WalletController.php
│   │   └── SearchController.php
│   ├── Middleware/
│   │   ├── RoleMiddleware.php
│   │   └── CheckWalletBalance.php
│   └── Requests/
│       ├── StoreOrderRequest.php
│       └── StoreMenuItemRequest.php
├── Models/
│   ├── User.php
│   ├── Category.php
│   ├── MenuItem.php
│   ├── Counter.php
│   ├── Order.php
│   ├── OrderItem.php
│   └── WalletTransaction.php
├── Notifications/
│   ├── OrderPlacedNotification.php
│   ├── OrderReadyNotification.php
│   └── WalletTopUpNotification.php
└── Services/
    ├── WalletService.php
    └── OrderService.php

resources/views/
├── layouts/
│   ├── app.blade.php
│   ├── nav.blade.php
│   └── sidebar.blade.php
├── admin/
│   ├── dashboard/index.blade.php
│   ├── categories/ (index, create, edit)
│   ├── menu/       (index, create, edit)
│   ├── orders/     (index, show)
│   ├── counters/   (index, create, edit)
│   ├── users/      (index, show, edit)
│   └── reports/    (index)
├── counter/
│   └── orders/     (index)
├── student/
│   ├── menu/       (index)
│   ├── orders/     (index, show)
│   └── wallet/     (index)
└── search/
    └── results.blade.php
```

---

## 🛣️ Routes Plan

```php
// Public
Route::get('/menu', [Student\MenuController::class, 'index'])->name('menu');

// Auth routes (all roles)
Route::middleware(['auth'])->group(function () {
    Route::get('/search', [SearchController::class, 'search'])->name('search');
});

// Student routes
Route::middleware(['auth', 'role:student'])->prefix('student')->group(function () {
    Route::get('/menu',              [Student\MenuController::class, 'index'])->name('student.menu');
    Route::post('/orders',           [Student\OrderController::class, 'store'])->name('student.orders.store');
    Route::get('/orders',            [Student\OrderController::class, 'index'])->name('student.orders.index');
    Route::get('/orders/{id}',       [Student\OrderController::class, 'show'])->name('student.orders.show');
    Route::get('/wallet',            [Student\WalletController::class, 'index'])->name('student.wallet');
});

// Counter routes
Route::middleware(['auth', 'role:counter'])->prefix('counter')->group(function () {
    Route::get('/orders',               [Counter\OrderController::class, 'index'])->name('counter.orders');
    Route::patch('/orders/{id}/status', [Counter\OrderController::class, 'updateStatus'])->name('counter.orders.status');
});

// Admin routes
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard',         [Admin\DashboardController::class, 'index'])->name('admin.dashboard');

    Route::resource('categories',    Admin\CategoryController::class);
    Route::resource('menu-items',    Admin\MenuItemController::class);
    Route::resource('orders',        Admin\OrderController::class)->only(['index','show']);
    Route::resource('counters',      Admin\CounterController::class);
    Route::resource('users',         Admin\UserController::class);

    Route::post('/users/{id}/topup', [Admin\UserController::class, 'topUp'])->name('admin.users.topup');
    Route::get('/reports',           [Admin\ReportController::class, 'index'])->name('admin.reports');
});
```

---

## 💰 Wallet Service Logic

```php
// app/Services/WalletService.php

class WalletService {

    // Deduct wallet when order is placed
    public function deduct(User $user, float $amount, string $reference): bool {
        if ($user->wallet_balance < $amount) return false;

        DB::transaction(function () use ($user, $amount, $reference) {
            $before = $user->wallet_balance;
            $user->decrement('wallet_balance', $amount);
            WalletTransaction::create([
                'user_id'        => $user->id,
                'type'           => 'debit',
                'amount'         => $amount,
                'balance_before' => $before,
                'balance_after'  => $user->wallet_balance,
                'reference'      => $reference,
                'description'    => 'Order payment',
            ]);
        });
        return true;
    }

    // Top up wallet (Admin action)
    public function topUp(User $user, float $amount, string $description): void {
        DB::transaction(function () use ($user, $amount, $description) {
            $before = $user->wallet_balance;
            $user->increment('wallet_balance', $amount);
            WalletTransaction::create([
                'user_id'        => $user->id,
                'type'           => 'credit',
                'amount'         => $amount,
                'balance_before' => $before,
                'balance_after'  => $user->wallet_balance,
                'reference'      => 'TOPUP-' . strtoupper(uniqid()),
                'description'    => $description,
            ]);
        });
    }
}
```

---

## 📊 Dashboard Data (Admin)

The Admin Dashboard should display:

```
STAT CARDS
├── Total Revenue Today
├── Total Orders Today
├── Total Menu Items (active)
└── Total Users

CHARTS
├── Revenue Overview     → Bar + Line (last 7 days)
├── Monthly Revenue      → Bar Chart (12 months)
└── Order Status Donut   → Pending / Preparing / Ready / Completed

TABLES
├── Recent Orders        → Last 10 orders with status
└── Popular Items        → Top 5 best-selling items

QUICK ACTIONS
├── Add New Menu Item
├── Add New Category
├── Add New Counter
└── Manage Users
```

---

## 📈 Reports Module

```
Daily Report
├── Revenue per hour
├── Total orders
└── Best-selling item

Monthly Report
├── Revenue per day (line chart)
├── Orders per day
└── New users registered

Yearly Report
├── Revenue per month (bar chart)
├── Orders per month
└── Month-over-month growth %

Export Options
├── PDF
└── Excel (.xlsx)
```

---

## 🔔 Notifications

```php
// Trigger points:

// 1. When order is placed
$student->notify(new OrderPlacedNotification($order));

// 2. When order is ready
$student->notify(new OrderReadyNotification($order));

// 3. When wallet is topped up
$user->notify(new WalletTopUpNotification($amount));
```

---

## 🏗️ Build Order (Follow This Sequence)

```
Phase 1 — Foundation
  [ ] Laravel install + Breeze Auth
  [ ] Database migrations (all tables above)
  [ ] Role middleware
  [ ] Seeders (roles, admin user, sample categories, menu items)

Phase 2 — Admin Panel
  [ ] Admin layout (sidebar + navbar with search)
  [ ] Category CRUD
  [ ] Menu Item CRUD (with image upload)
  [ ] Counter CRUD
  [ ] User management + Wallet top-up

Phase 3 — Student Side
  [ ] Browse menu by category
  [ ] Cart system (session-based)
  [ ] Place order (wallet deduction)
  [ ] Order history + status tracking

Phase 4 — Counter Side
  [ ] Counter dashboard (live orders)
  [ ] Update order status (pending→preparing→ready→completed)

Phase 5 — Dashboard & Reports
  [ ] Admin dashboard with stat cards
  [ ] Revenue charts (daily, monthly, yearly drill-down)
  [ ] Reports with export

Phase 6 — Polish
  [ ] Search function (menus, users, orders)
  [ ] Notifications (in-app)
  [ ] Mobile responsive
  [ ] Final testing
```

---

## ⚡ Performance Rules (MUST FOLLOW)

> Apply these rules to EVERY file you generate. Never skip them even for simple features.

### 1. Always Eager Load Relationships (No N+1 Query)

```php
// ❌ BAD — causes N+1 queries
$orders = Order::all();
foreach ($orders as $order) {
    echo $order->user->name;      // new query per row
    echo $order->menuItems->count(); // new query per row
}

// ✅ GOOD — 1 query total
$orders = Order::with(['user', 'orderItems.menuItem', 'counter'])->get();
```

### 2. Select Only Columns You Need

```php
// ❌ BAD — loads all columns including large blobs
$users = User::all();

// ✅ GOOD — only what the view needs
$users = User::select('id', 'name', 'email', 'wallet_balance', 'role')->get();
```

### 3. Always Paginate Large Lists

```php
// ❌ BAD — loads thousands of rows into memory
$orders = Order::with('user')->get();

// ✅ GOOD — paginate every index page
$orders = Order::with(['user', 'counter'])
               ->latest()
               ->paginate(15);
```

### 4. Use Database Indexes on Frequently Queried Columns

```php
// In every migration, add indexes on foreign keys and filter columns:
$table->index('status');           // orders filtered by status constantly
$table->index('user_id');          // FK always needs index
$table->index('created_at');       // used in latest() / date filters
$table->index(['user_id', 'status']); // composite for wallet queries
```

### 5. Cache Heavy Dashboard Queries

```php
// ❌ BAD — runs 4 DB queries on every dashboard page load
$totalRevenue = Order::sum('total_amount');
$totalOrders  = Order::count();

// ✅ GOOD — cache for 5 minutes, auto-refresh
$totalRevenue = Cache::remember('dashboard.revenue', 300, fn() =>
    Order::where('status', 'completed')->sum('total_amount')
);
$totalOrders = Cache::remember('dashboard.orders', 300, fn() =>
    Order::count()
);

// Clear cache when new order is completed:
Cache::forget('dashboard.revenue');
Cache::forget('dashboard.orders');
```

### 6. Use Chunking for Bulk Operations

```php
// ❌ BAD — loads all records into memory
Order::all()->each(function ($order) { ... });

// ✅ GOOD — processes 100 at a time
Order::chunk(100, function ($orders) {
    foreach ($orders as $order) { ... }
});
```

### 7. Avoid Raw Queries in Loops

```php
// ❌ BAD — query inside loop
foreach ($menuItems as $item) {
    $item->total_sold = DB::table('order_items')
        ->where('menu_item_id', $item->id)->sum('quantity');
}

// ✅ GOOD — one query with withCount or subquery
$menuItems = MenuItem::withCount('orderItems')
    ->withSum('orderItems', 'quantity')
    ->get();
```

### 8. Use Queue for Notifications

```php
// ❌ BAD — sends notification inline, slows down response
$student->notify(new OrderReadyNotification($order));

// ✅ GOOD — push to queue, return response immediately
$student->notify((new OrderReadyNotification($order))->onQueue('notifications'));
```

---

## 🧹 Code Quality Rules (MUST FOLLOW)

> These rules keep the codebase clean, readable, and maintainable.

### 1. Always Use Form Request Classes for Validation

```php
// ❌ BAD — validation inside controller
public function store(Request $request) {
    $request->validate(['name' => 'required', 'price' => 'required|numeric']);
}

// ✅ GOOD — dedicated Request class
// app/Http/Requests/StoreMenuItemRequest.php
public function rules(): array {
    return [
        'name'        => 'required|string|max:255',
        'price'       => 'required|numeric|min:0',
        'category_id' => 'required|exists:categories,id',
        'image'       => 'nullable|image|mimes:jpg,png,webp|max:2048',
    ];
}
// Controller just does:
public function store(StoreMenuItemRequest $request) { ... }
```

### 2. Keep Controllers Thin — Logic Goes in Services

```php
// ❌ BAD — fat controller with business logic
public function store(Request $request) {
    $before = auth()->user()->wallet_balance;
    if ($before < $request->total) abort(422, 'Insufficient balance');
    auth()->user()->decrement('wallet_balance', $request->total);
    WalletTransaction::create([...]);
    Order::create([...]);
    // ... 30 more lines
}

// ✅ GOOD — thin controller, service handles logic
public function store(StoreOrderRequest $request, OrderService $orderService) {
    $order = $orderService->placeOrder(auth()->user(), $request->validated());
    return redirect()->route('student.orders.show', $order)->with('success', 'Order placed!');
}
```

### 3. Always Use Model Relationships — Never Manual Joins

```php
// ❌ BAD — raw join
DB::table('orders')
  ->join('users', 'users.id', '=', 'orders.user_id')
  ->join('order_items', 'order_items.order_id', '=', 'orders.id')
  ->select(...)
  ->get();

// ✅ GOOD — Eloquent relationships
Order::with(['user:id,name,email', 'orderItems.menuItem:id,name,price'])->get();
```

### 4. Use Enums or Constants for Status Values

```php
// ❌ BAD — magic strings everywhere
if ($order->status === 'pending') { ... }
$order->update(['status' => 'completed']);

// ✅ GOOD — PHP 8.1 Enum
// app/Enums/OrderStatus.php
enum OrderStatus: string {
    case Pending   = 'pending';
    case Preparing = 'preparing';
    case Ready     = 'ready';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}

// Usage:
if ($order->status === OrderStatus::Pending) { ... }
$order->update(['status' => OrderStatus::Completed]);
```

### 5. Use Accessor / Mutator for Repeated Formatting

```php
// ❌ BAD — formatting repeated in every view
{{ number_format($order->total_amount, 2) }}
{{ '$' . number_format($user->wallet_balance, 2) }}

// ✅ GOOD — Accessor on Model
// In Order.php model:
protected function formattedTotal(): Attribute {
    return Attribute::get(fn() => '$' . number_format($this->total_amount, 2));
}
// In view: {{ $order->formatted_total }}
```

### 6. Always Wrap Financial Operations in DB::transaction()

```php
// ❌ BAD — if Order::create() fails, wallet already deducted
$user->decrement('wallet_balance', $total);
Order::create([...]);
OrderItem::insert([...]);

// ✅ GOOD — all-or-nothing
DB::transaction(function () use ($user, $total, $data) {
    $user->decrement('wallet_balance', $total);
    $order = Order::create($data['order']);
    OrderItem::insert($data['items']);
    WalletTransaction::create($data['transaction']);
});
```

### 7. Generate Unique Reference Numbers Safely

```php
// ❌ BAD — not guaranteed unique under load
'reference_no' => 'ORD-' . time()

// ✅ GOOD — UUID or padded auto-increment
'reference_no' => 'ORD-' . strtoupper(substr(Str::uuid(), 0, 8))
// e.g. ORD-A1B2C3D4
```

### 8. Blade: Never Put Logic in Views

```blade
{{-- ❌ BAD — business logic in Blade --}}
@if(DB::table('orders')->where('user_id', auth()->id())->count() > 0)

{{-- ✅ GOOD — pass prepared data from controller --}}
@if($hasOrders)

{{-- ❌ BAD — formatting in view --}}
{{ '$' . number_format($item->price, 2) }}

{{-- ✅ GOOD — use accessor --}}
{{ $item->formatted_price }}
```

---

## 🔒 Security Rules (MUST FOLLOW)

```php
// 1. Always use Mass Assignment protection in every Model
protected $fillable = ['name', 'price', 'category_id']; // whitelist only

// 2. Never expose sensitive fields
protected $hidden = ['password', 'remember_token', 'wallet_balance']; // hide from JSON

// 3. Always authorize before acting
public function update(Request $request, MenuItem $menuItem) {
    $this->authorize('update', $menuItem); // use Policies
}

// 4. Validate file uploads strictly
'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048'

// 5. Use CSRF on all POST/PATCH/DELETE forms
<form method="POST">
    @csrf
    @method('PATCH')
</form>

// 6. Never trust user input in queries — always use Eloquent or bindings
// ❌ BAD
DB::select("SELECT * FROM users WHERE name = '$name'");
// ✅ GOOD
DB::select("SELECT * FROM users WHERE name = ?", [$name]);
```

---

## 🚀 AI Prompt Instructions (OpenCode / Free Model)

Copy and paste this exact prompt when starting with OpenCode or any free AI model:

```
You are a senior Laravel developer. I am giving you a full system plan.
Read every section carefully before writing any code.

SYSTEM: University Cafeteria Management System
STACK: Laravel 13, PHP 8.4, MySQL, Blade, Bootstrap 5

STRICT RULES — follow these in every single file you generate:

PERFORMANCE:
- Always eager load with with() — never cause N+1 queries
- Always paginate() lists — never use get() on index pages
- Select only needed columns with select()
- Add database indexes on all FK columns and status/created_at
- Cache dashboard queries with Cache::remember() for 300 seconds
- Use queued notifications — never send inline

CODE QUALITY:
- Use Form Request classes for all validation — never validate in controller
- Keep controllers under 30 lines — put logic in Service classes
- Use PHP 8.1 Enums for all status fields (OrderStatus, UserRole)
- Use Model Accessors for all price/currency formatting
- Wrap ALL financial operations in DB::transaction()
- Never put logic or DB queries inside Blade views

SECURITY:
- Define $fillable on every Model — never use $guarded = []
- Use Laravel Policies for authorization — never check roles in controllers
- Validate all file uploads with mimes and max size
- Always use @csrf in forms

OUTPUT FORMAT:
- Show one file at a time
- Add a comment at the top of each file explaining what it does
- After each file ask: "Ready for next file?" before continuing
- If you are unsure about a column name or relationship, ask me first

Now read the plan below and start with Phase 1.
Do not skip ahead. Complete each phase fully before moving on.
```

---

*Generated plan for University Cafeteria Management System*
*Stack: Laravel 13 · MySQL · Bootstrap 5 · Laravel Echo*
*Optimized for: OpenCode free model / any AI coding assistant*
