# CampusBite — Step 1 Audit Report & Phased Implementation Plan

> **Audit Scope:** Read-only inspection of the existing CampusBite codebase, database schema, workflows, UI architecture, and test suite.  
> **Audit Date:** 2026-12-14

---

## 1. Existing Modules & Implementation Status

| Module | Status | Verified Capabilities | Gaps / Partial Areas |
| :--- | :--- | :--- | :--- |
| **Student Storefront & Ordering** | **Implemented** | Public menu (`app/Http/Controllers/MenuController.php`), categories, individual counter pages (`/stalls/{counter:slug}`), session cart with portion/spice/addon customizations (`app/Http/Controllers/CartController.php`, `app/Support/StudentCartSummary.php`), promo codes, Bite Points redemption/earning, favorites, reviews, multi-counter split checkout (`app/Services/OrderService.php`), pickup slots, live order status polling, cancellation, public TV pickup board (`app/Http/Controllers/OrderController.php`). | Bite Points are granted at placement even for unpaid KHQR/cash orders and are not reversed on cancellation. Post-payment KHQR cancellation does not trigger a refund. |
| **Mobile / Sanctum API (`/api/v1`)** | **Partially Implemented** | Register, login, logout, profile, categories, menu, wallet balance/transactions, single-counter order placement (`app/Http/Controllers/Api/V1/OrderController.php`, `app/Http/Controllers/Api/V1/WalletController.php`). | API order placement calls `OrderService::place()` instead of `placeSplitByCounter()`, lacks `payment_method` / `pickup_slot` / `promo_code` / `bite_points`, and exposes an unguarded `POST /api/v1/wallet/topup` ("Manual top-up"). |
| **Counter Portal (`/counter/{counter}`)** | **Implemented** | Counter-scoped access via `counter:staff` / `counter:admin` (`app/Http/Middleware/CounterMiddleware.php`, `app/Policies/CounterPolicy.php`), dashboard with 7-day analytics & USD/KHR toggle (`app/Http/Controllers/Counter/DashboardController.php`), Livewire polling kitchen queue (`app/Livewire/Counter/OrderQueue.php`), order ledger & cash confirmation, menu item CRUD & sold-out toggle, counter staff/admin assignment. | No cashier shifts/cash drawer reconciliation, no counter ownership/vendor context, no ingredient inventory or recipe deduction, no counter expense/settlement visibility. |
| **Admin Console (`/admin`)** | **Implemented** | Cached KPI dashboard (`app/Services/DashboardStats.php`, `app/Observers/DashboardStatsInvalidator.php`), drill-down revenue analytics (`app/Services/RevenueAnalytics.php`), categories, menu items, counters, orders, users & wallet adjustments, announcements, global search (`app/Http/Controllers/SearchController.php`), trading reports with PDF/CSV/XLSX export (`app/Services/ReportService.php`, `app/Http/Controllers/Admin/ReportController.php`, `app/Exports/OrdersExport.php`). | Assumes all counter revenue belongs to the platform/cafeteria; no vendor management, contracts, expenses, COGS, inventory, purchasing, or vendor settlements. Report payment/service filter values mismatch `Order` values. |
| **Wallets & Payments** | **Implemented** | Atomic wallet ledger with `balance_before` / `balance_after` (`app/Services/WalletService.php`), Bakong EMVCo KHQR payload + SVG generation & Open API polling + local sandbox simulator (`app/Services/BakongKhqrService.php`, `app/Services/PaymentService.php`), cash-due anti-spam cap & confirmation, scheduled expiry (`payments:expire`). | `payments` records have no `counter_id` or cash session link; KHQR split bills settle multiple counters in one `Payment` row without per-counter allocation records; no KHQR refund flow. |
| **Auth, Security & Notifications** | **Implemented** | Fortify + 2FA + Passkeys + Google OAuth (`app/Models/User.php`), `security_events`, role-aware deduplicated notifications (`app/Services/NotificationDispatcher.php`), per-user preferences, WebPush subscriptions, pickup reminders (`orders:send-pickup-reminders`). | — |
| **Hybrid Business Ownership & Vendors** | **Missing** | — | No `ownership_type` on counters, no vendor entities/profiles/users, no business agreements, fixed rent, or sales commission rules. |
| **Cashier Sessions & Cash Reconciliation** | **Missing** | — | No cash sessions/shifts, opening float, cash paid-in/paid-out, closing count, expected-cash calculation, discrepancy tracking, or manager approval. |
| **Inventory & Recipes** | **Missing** | Only `menu_items.is_available` boolean exists. | No ingredients, units, recipes/BOM, stock levels, movements, adjustments, transfers, stock counts, wastage/spoilage, low-stock alerts, or counter/ownership stock separation. |
| **Purchasing & Suppliers** | **Missing** | — | No suppliers, purchase requests, approvals, POs, goods receipts, supplier invoices, or supplier payments. |
| **Expenses, COGS & Vendor Settlements** | **Missing** | — | No expense categories, expenses, counter allocation, COGS, university vs. vendor P&L separation, vendor settlements, or settlement payments. |

---

## 2. Existing Database Structure & Important Relationships

### Core Tables & Relationships

- **Identity & Access:**
  - `users` (`is_admin`, `bite_points`, profile & notification fields; legacy `role`, `student_id`, `wallet_balance` were dropped in `2026_10_04_160000_drop_unused_user_columns.php` and `student_id` was later re-added as profile metadata in `2026_12_10_000002_add_profile_fields_to_users_table.php`).
  - `counters` (`name`, `slug` unique, `status` enum `active|inactive|maintenance`, `operating_hours` JSON, `location`, `image_url`).
  - `counter_users` (`counter_id`, `user_id`, `role` enum `admin|staff`, unique `(counter_id, user_id)`). Authorization flows through `User::is_admin` + `counter_users` pivot (`CounterMiddleware`, `CounterPolicy`, `Gate::define('manage-counter-users')`).
- **Catalog & Engagement:**
  - `categories` (`name`, `slug` unique, `is_active`, `sort_order`).
  - `menu_items` (`category_id` cascade, `counter_id` nullable set-null, `price`, `is_available`, `preparation_time`, `prep_minutes`, `dietary_tags` JSON, `rating_avg`, `rating_count`).
  - `favorite_menu_items` (`user_id`, `menu_item_id`), `menu_item_reviews` (`user_id`, `menu_item_id`, `order_id`, `rating`, `comment`), `promo_codes` (`code`, `discount_type`, `discount_value`, `min_order_amount`, `is_active`, `expires_at`).
- **Orders & Payments:**
  - `orders` (`user_id`, `counter_id` nullable set-null, `reference_no` unique, `total_amount`, `status` string `pending|preparing|ready|completed|cancelled`, `pickup_slot`, `service_mode`, `payment_method`, `promo_code`, `discount_amount`, `points_redeemed`, `points_earned`, `payment_status`, `payment_id` nullable set-null, `paid_at`).
  - `order_items` (`order_id`, `menu_item_id`, `quantity`, `price`, `customizations` JSON).
  - `payments` (`user_id`, `method` `khqr|cash`, `status` `pending|paid|expired|cancelled`, `reference` unique, `amount`, `currency`, `khqr_payload`, `khqr_md5`, `bank_hash` unique, `payer_account`, `confirmed_by` FK `users`, `expires_at`, `paid_at`, `last_checked_at`).
- **Wallets:**
  - `wallets` (`user_id` unique, `balance`).
  - `wallet_transactions` (`wallet_id`, `type` enum `credit|debit`, `amount`, `balance_before`, `balance_after`, `description`, `reference`).
- **Notifications & Security:**
  - `notifications` (UUID), `notification_preferences`, `push_subscriptions`, `announcements`, `security_events`, `passkeys`, `personal_access_tokens`.

### Critical Monetary Storage Convention

> **Important:** Despite columns being defined as `decimal(12, 2)` / `decimal(10, 2)` in migrations, **all monetary amounts across the entire application are stored in minor units (cents)** — e.g., `$50.00` is stored as `5000` (see `app/Support/Money.php`, `app/Concerns/FormatsMoney.php`, `database/seeders/MenuItemSeeder.php`, and `tests/Feature/OrderPlacementTest.php`). All new monetary columns, calculations, and reports must preserve this exact minor-unit convention (or explicitly convert via `Money`) so existing totals and `Money::format()` remain consistent.

---

## 3. Existing Order & Payment Workflows

1. **Cart & Multi-Counter Splitting:**
   - `OrderController::store()` delegates to `OrderService::placeSplitByCounter()` inside a single `DB::transaction()`.
   - Items are grouped by `counter_id`, promo/Bite Points discounts are prorated across counter tickets (remainder assigned to last ticket), and one `Order` ticket is created per counter.
2. **Three Payment Paths:**
   - **`campus_wallet`**: Calls `WalletService::debit()` inside the placement transaction with `lockForUpdate()` on `wallets`, writing `balance_before`/`balance_after` ledger entries. Order starts as `payment_status = paid`, `status = pending`.
   - **`khqr_demo`**: Creates one `Payment` bill (`method = khqr`, `status = pending`, dynamic EMVCo CRC-16 QR via `BakongKhqrService::buildDynamicPayload()`) linked to all split orders (`payment_status = awaiting_payment`). Orders are hidden from kitchens via `Order::scopeKitchenVisible()` and blocked from `preparing`/`ready`/`completed` transitions until `PaymentService::markKhqrPaid()` runs (either via live Bakong API polling or sandbox `simulate` in non-production). Overdue bills are expired by `payments:expire`.
   - **`counter_cash`**: Guarded by `guardActiveCashDueLimit()` (max 2 active unpaid cash orders per student). Orders enter kitchen queue immediately with `payment_status = cash_due`. Staff/admin cannot transition to `completed` until `PaymentService::confirmCashPayment()` creates a paid `Payment(method = cash)` and marks the order `paid`.
3. **Order Lifecycle & Cancellation:**
   - Transitions are enforced in `OrderStatus::allowedTransitions()` and `OrderService::transition()`.
   - Cancelling a `campus_wallet` order calls `OrderService::refund()`, which checks `WalletTransaction` for an existing debit on `$order->reference_no` and absence of a credit on the same reference (preventing double refunds), then credits the wallet.

---

## 4. Existing UI Architecture & Reusable Components

- **Student Storefront (`resources/views/components/layouts/public.blade.php`):** Mariposa Espresso & Cream editorial design (`#3E1F1A`, `#F5EFE0`, `#B23A2E`, `#F0C859`, `#2A6B6E`) with Tailwind CSS, sticky top bar, mobile drawer, dish spotlight modal, bottom cart bar, and pickup board drawer.
- **Admin Console (`resources/views/components/admin/layouts/app.blade.php`):** Crystal Glass Light/Dark system (`resources/css/crystal.css` + Bootstrap 5 + Tailwind), 64px hover-expanding/pinnable sidebar rail, fixed frosted header driven by `app/Support/AdminPageContext.php`, command palette (`⌘ K`), bottom floating dock, and reusable components: `<x-table-card>`, `<x-admin.dialog>`, `<x-admin.active-filter-chips>`, `<x-admin.sidebar-flyout>`, `<x-notification-bell>`, `<x-pagination.pill>`, `<x-image-upload>`.
- **Counter Portal (`resources/views/components/counter/layouts/app.blade.php`):** Shares the Crystal Glass shell scoped to `$counter`, with Livewire `OrderQueue` (`wire:poll.5s`), station mode switcher (`active`/`maintenance`/`inactive`), USD/KHR toggle, and `<x-admin.dialog>`.

---

## 5. Existing Test Results & Tooling Baseline

- **`php artisan test`** (SQLite `:memory:`):
  - **339 tests, 1341 assertions — 337 passed, 2 failed** (49.4s).
  - **Failures (both in `tests/Feature/CrystalDarkThemeTest.php`):**
    1. `test_header_is_fixed_to_the_top_of_the_viewport`: expects `top: 14px` in `.admin-header`, while `resources/css/crystal.css` currently defines `top: 12px`.
    2. `test_fixed_layers_clear_the_sidebar_rail`: expects `margin-left: 256px` in `crystal.css`, while `resources/css/crystal.css` was tightened to `margin-left: 228px` (matching `tests/Feature/SidebarPinTest.php`).
- **`composer lint:check` (Laravel Pint):** **Passed**.
- **`composer types:check` (PHPStan level 7):** Failed in sandbox due to `EPERM` on `tcp://127.0.0.1` parallel worker IPC (`phpstan.neon` runs level 7 across `app/`, `bootstrap/app.php`, `config/`, `database/`, `routes/`).

---

## 6. Incomplete, Inconsistent, or Risky Implementations Found

1. **Broken Report Dimensional Filters & Export Labels:**
   - `Order::paymentMethodOptions()` stores `'campus_wallet'`, `'khqr_demo'`, `'counter_cash'` (and `ReportDemoSeeder` seeds `'khqr'` / `'campus_wallet'`), and `Order::serviceModeOptions()` stores `'pickup'`, `'dine_in'`, `'take_away'`.
   - `app/Http/Requests/Admin/ReportRequest.php` and `resources/views/admin/reports/index.blade.php` filter using `'wallet'`, `'khqr'`, `'cash'` and `'takeaway'`, and `ReportController::csv()` / `OrdersExport::map()` check `'khqr'` / `'cash'` instead of `'khqr_demo'` / `'counter_cash'`.
2. **Post-Payment KHQR Cancellation & Bite Points Integrity:**
   - Cancelling a **paid** KHQR order in `Pending`/`Preparing`/`Ready` via `OrderService::transition(..., Cancelled)` does not issue a wallet refund or record a refund obligation because `OrderService::refund()` only checks `WalletTransaction` debits.
   - `BitePoints` are credited on order placement (even for unpaid `awaiting_payment` KHQR or `cash_due` orders) and are not clawed back on cancellation.
3. **API v1 Parity & Wallet Top-Up Risk:**
   - `Api\V1\OrderController::store()` bypasses `placeSplitByCounter()` and payment method options; `Api\V1\WalletController::topup()` allows unverified self-crediting (`Manual top-up`).
4. **Admin Sidebar Badge Counts Unpaid KHQR Orders:**
   - `AppServiceProvider::shareAdminNavBadge()` reads `DashboardStats::byStatus()`, which does not filter out `awaiting_payment` / `expired` orders (`kitchenVisible()`), inflating pending counts.
5. **Single-Owner Financial Assumption:**
   - `DashboardStats`, `ReportService`, `RevenueAnalytics`, and `Admin\CounterController::show()` aggregate all `completed` `orders.total_amount` as undifferentiated cafeteria revenue — no distinction between university-owned vs. vendor-owned sales, discounts vs. gross sales, or refunds.
6. **Crystal CSS Test Drift & Workspace Clutter:**
   - The 2 `CrystalDarkThemeTest` assertions need alignment with `crystal.css`, and the repository root contains leftover `scratch_*.py` / `junit.xml` files.

---

## 7. Missing Hybrid Business Capabilities (Against Requirements)

- **Phase 1:** Counter ownership model (`university_owned` vs. `vendor_operated`), Vendor profiles & vendor user linkage, Business agreements (effective date ranges, fixed rental fees, percentage/tiered/flat sales commission rules, status & audit history).
- **Phase 2:** Daily counter operations — Cashier sessions/shifts per counter per day, opening cash float, cash sales, cash refunds, cash paid-in/paid-out movements, closing cash count, expected cash (`Opening + Cash Sales + Paid-In - Cash Refunds - Paid-Out`), shortage/overage variance, discrepancy notes, manager approval, session history (isolated from KHQR/wallet).
- **Phase 3:** Inventory management — Ingredients, counter-scoped & ownership-aware inventory records, menu item recipes & recipe items, stock receiving, movements ledger, adjustments, inter-counter transfers, physical stock counts, wastage/expired/damaged recording, low-stock alerts, concurrency-safe (`lockForUpdate()`) stock deduction on order release/prep and non-restoring refund rules for prepared/consumed food.
- **Phase 4:** Purchasing & suppliers — Suppliers, purchase requests, manager approval, purchase orders, supplier deliveries, goods receipts (stock increases only on GRN), supplier invoices, payment recording, purchasing history.
- **Phase 5:** Financial management — Expense categories, business expenses with counter allocation, COGS tracking, University-owned operating profit (`Net Sales - COGS - Operating Expenses`), Vendor net income & university rent/commission receivables, vendor settlement runs & settlement payments, outstanding vendor balances, immutable financial ledger/audit trail, webhook/settlement idempotency.
- **Phase 6:** Extended admin reporting — Gross sales, discounts, refunds, net sales, payment method breakdown (Cash / KHQR / Wallet), counter performance, university profit vs. vendor sales vs. university rent/commission income, vendor settlement obligations & outstanding balances, expenses, inventory costs, stock alerts, cash discrepancies; filters by date range, counter, vendor, ownership model, payment method, and order status.

---

## 8. Phased Implementation Plan (Mapped to Existing Codebase)

> **Guiding Principle:** Preserve all existing URLs, route names, `Money` minor-unit convention (cents), `OrderService`/`PaymentService`/`WalletService` flows, and Crystal Glass / Mariposa Espresso UI design systems.

### Phase 0 — Baseline Hygiene (Quick Pre-Step)
- Fix `ReportRequest` / `admin/reports/index.blade.php` / `ReportController::csv` / `OrdersExport` payment-method & service-mode filter mapping (`campus_wallet` / `khqr_demo` / `counter_cash`, `take_away`, supporting legacy `khqr` alias).
- Resolve the 2 failing CSS assertions in `CrystalDarkThemeTest` and scope `DashboardStats` active-queue counts cleanly.

### Phase 1 — Business Ownership, Vendors & Agreements
- **Extend Existing:** `Counter` model/controller/views (`admin/counters/*`, `StoreCounterRequest`, `UpdateCounterRequest`), `User` & `counter_users` pivot (keep existing counter staff assignments intact; add `vendor_users` without breaking `counter:staff` / `counter:admin`), `AdminPageContext`, admin sidebar & dock.
- **New Entities & Migrations:**
  - `vendors` (profile, legal/contact info, status, payout details) + `vendor_users` pivot (linking vendor owner/manager users to vendor profiles).
  - Add `ownership_type` (`university_owned` | `vendor_operated`, default `university_owned`) and nullable `vendor_id` FK on `counters`.
  - `business_agreements` (`counter_id`, `vendor_id`, `agreement_code`, `effective_from`, `effective_to`, `rental_fee_cents`, `rental_cycle`, `commission_type` `none|percent|fixed_per_order|hybrid`, `commission_rate_bps` / `commission_fixed_cents`, `status` `draft|active|expired|terminated`, `notes`, `approved_by`, `approved_at`) + `business_agreement_logs` (immutable change history).
- **UI & Services:** `App\Services\AgreementService`, `App\Http\Controllers\Admin\VendorController`, agreement management inside `admin/counters/show` and dedicated Vendor screens in Crystal Glass style.

### Phase 2 — Daily Counter Operations (Cashier Sessions & Reconciliation)
- **Extend Existing:** `Counter\DashboardController`, `PaymentService::confirmCashPayment()`, `counter` sidebar (`components/counter/layouts/app.blade.php`), `payments` table (nullable `counter_id`, `cash_session_id` for cash confirmations).
- **New Entities & Migrations:**
  - `cash_sessions` (`counter_id`, `opened_by`, `closed_by`, `approved_by`, `session_code`, `shift_label`, `status` `open|closed|approved|flagged`, `opening_cash`, `cash_sales_total`, `cash_refunds_total`, `cash_paid_in_total`, `cash_paid_out_total`, `expected_cash`, `actual_cash`, `variance_amount`, `discrepancy_reason`, `opened_at`, `closed_at`, `approved_at`).
  - `cash_movements` (`cash_session_id`, `counter_id`, `type` `paid_in|paid_out|cash_sale|cash_refund`, `amount`, `order_id` nullable, `payment_id` nullable, `reason`, `recorded_by`).
- **Workflow Rules:** Enforce active open cash session when confirming counter cash (or configurable fallback), auto-record `cash_sale` movement inside `PaymentService::confirmCashPayment()` transaction, compute expected cash strictly from `Opening + Cash Sales + Paid-In - Cash Refunds - Paid-Out`, exclude KHQR and Wallet from cash drawer totals, support multiple shifts per counter per day, manager approval workflow.

### Phase 3 — Inventory Management & Recipes
- **Extend Existing:** `MenuItem` (link to recipe / optional `track_inventory` flag), `OrderService` (`place`, `placeSplitByCounter`, `transition`), `PaymentService::markKhqrPaid()`, `NotificationDispatcher::notifyStockAlert()`, counter/admin navigation.
- **New Entities & Migrations:**
  - `ingredients` (`sku`, `name`, `unit`, `ownership_type`, `counter_id` nullable for shared university central vs. counter/vendor stock, `vendor_id` nullable, `reorder_level`, `cost_per_unit_cents`, `is_active`).
  - `inventory_balances` (`ingredient_id`, `counter_id` nullable, `quantity_on_hand` decimal(14,4), `reserved_quantity` decimal(14,4), `average_cost_cents`).
  - `recipes` (`menu_item_id` unique, `yield_qty`, `notes`) & `recipe_items` (`recipe_id`, `ingredient_id`, `quantity_required` decimal(14,4), `wastage_factor_pct`).
  - `stock_movements` (immutable ledger: `ingredient_id`, `counter_id`, `type` `receipt|sale_deduction|adjustment|transfer_in|transfer_out|wastage|expired|damaged|count_variance|order_reversal`, `quantity_delta`, `unit_cost_cents`, `total_cost_cents`, `reference_type`/`reference_id`, `recorded_by`, `notes`).
  - `stock_counts` & `stock_count_items`, `stock_transfers`, `wastage_logs`.
- **Deduction & Reversal Rules:** Deduct stock atomically with `lockForUpdate()` when an order becomes kitchen-visible (`campus_wallet` / `counter_cash` placement, or `PaymentService::markKhqrPaid()` for KHQR). On cancellation: if `Pending` (not yet prepared), reverse unused ingredients; if `Preparing` or `Ready` (prepared/consumed food), **do not** restore to available stock — record as wastage/consumed loss instead.

### Phase 4 — Purchasing & Suppliers
- **Extend Existing:** Phase 3 `ingredients`, `inventory_balances`, `stock_movements`, and Admin/Counter navigation.
- **New Entities & Migrations:**
  - `suppliers` (`name`, `code`, `contact_name`, `phone`, `email`, `address`, `payment_terms`, `is_active`).
  - `purchase_requests` & `purchase_request_items` (counter-requested, manager approval workflow).
  - `purchase_orders` & `purchase_order_items` (`po_number`, `supplier_id`, `counter_id` nullable, `ownership_type`, `status` `draft|approved|ordered|partially_received|received|cancelled`, `expected_date`, `total_amount`).
  - `goods_receipts` & `goods_receipt_items` (`grn_number`, `purchase_order_id`, `received_by`, `received_at` — **only GRN increments `inventory_balances` and writes `stock_movements`** + updates moving-average ingredient cost).
  - `supplier_invoices` & `supplier_payments` (3-way match against PO/GRN, partial/full payment tracking).

### Phase 5 — Financial Management, Expenses, COGS & Vendor Settlements
- **Extend Existing:** `WalletService`, `PaymentService`, `OrderService` (add proper KHQR refund handling & order-level COGS snapshot/lookup), `Admin\ReportController`.
- **New Entities & Migrations:**
  - `expense_categories` & `expenses` (`counter_id` nullable, `vendor_id` nullable, `ownership_type`, `expense_category_id`, `amount`, `expense_date`, `description`, `receipt_ref`, `recorded_by`, `approved_by`).
  - `vendor_settlements` (`settlement_no`, `vendor_id`, `counter_id`, `business_agreement_id`, `period_start`, `period_end`, `gross_sales`, `discounts`, `refunds`, `net_sales`, `commission_amount`, `rental_fee_amount`, `university_share_total`, `vendor_payable_amount`, `paid_amount`, `balance_due`, `status` `draft|finalized|partially_paid|paid`, unique period/counter constraint preventing duplicate settlement generation).
  - `settlement_payments` (`vendor_settlement_id`, `amount`, `payment_method`, `reference`, `paid_at`, `recorded_by`).
  - `financial_transactions` (immutable unified accounting ledger tagging `ownership_type`, `counter_id`, `vendor_id`, `source_type`/`source_id`, `category`, `direction`, `amount`).
- **Accounting Formulas:**
  - **University-Owned Counter:** `Net Sales = Gross Sales - Discounts - Refunds`; `Operating Profit = Net Sales - COGS - Allocated Operating Expenses`.
  - **Vendor-Operated Counter:** Vendor sales are tracked separately as `Vendor Sales` (never double-counted as University Sales Revenue). University recognizes only `Rental Income + Commission Income` from active effective-dated `BusinessAgreement`s; Vendor remaining business income accounts for `Vendor Net Sales - University Rent/Commission - Vendor COGS - Vendor Operating Expenses`.

### Phase 6 — Admin Management & Financial Reporting
- **Extend Existing:** `app/Services/ReportService.php`, `app/Http/Controllers/Admin/ReportController.php`, `app/Http/Requests/Admin/ReportRequest.php`, `app/Exports/OrdersExport.php`, `resources/views/admin/reports/index.blade.php`, `resources/views/admin/reports/pdf.blade.php`, and `app/Services/DashboardStats.php`.
- Add clear accounting definitions and KPIs for: Total Orders, Gross Sales, Discounts, Refunds, Net Sales, Payment Method totals (Cash / KHQR / Wallet), Counter Performance, University Counter Operating Profit, Vendor Sales (segregated), University Rental Income, University Commission Income, Settlement Obligations & Outstanding Balances, Operating Expenses, Inventory Costs, Low-Stock Alerts, and Cash Discrepancies — filterable by Date Range, Counter, Vendor, Ownership Model, Payment Method, and Order Status.

### Phase 7 — End-to-End Integration & Comprehensive Test Suite
- End-to-end feature tests covering university vs. vendor accounting, effective-dated agreements/commissions/rent, cash session opening/movements/closing/approval, atomic inventory deductions + non-restoring prepared-food refunds + wastage, purchasing 3-way GRN flow, expense allocation, duplicate-settlement/callback idempotency, authorization boundaries, and full report accuracy, while keeping all 339+ existing tests green.
