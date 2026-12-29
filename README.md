# 🍽️ Restaurant Supply Chain and Inventory Hub

**CSE470 — Software Engineering | Section 9 | BRAC University**

A comprehensive restaurant inventory management & procurement system built with **Laravel 11**, **Bootstrap 5**, and **SQLite**.

👉 **Live GitHub Repository:** [https://github.com/zhnverse/Restaurant-Supply-Chain-and-Inventory-Hub](https://github.com/zhnverse/Restaurant-Supply-Chain-and-Inventory-Hub)

---

## 📋 Implemented Features (F1–F20 + Auth System)

Full status list: [`docs/FEATURE_STATUS.md`](docs/FEATURE_STATUS.md).

### 🔐 Authentication System (Login & Logout)
- Full authentication with email & password, session regeneration, and remember-me.
- Role-based views & permissions (**Manager** vs **Staff**).
- One-click quick login buttons for instant role testing during demonstrations.

### F1 — Recipe-Based Inventory Deduction
- Define dish recipes specifying exact ingredient quantities required per serving.
- Kitchen POS sale recording verifies usable stock in real-time.
- Automatically deducts ingredient stock atomically across batches (FIFO).
- **Strict Stock Guard:** Immediately rejects the sale if usable inventory is insufficient.

### F2 — Batch Expiry Monitoring
- Track individual ingredient batches with expiry dates, quantities, and cost.
- Configurable warning window filter (3, 7, 14, 30 days) with critical countdown alerts.
- **SRS Food Safety Rule:** Expired stock is automatically quarantined and excluded from usable inventory.

### F3 — Automatic Reorder Drafting
- Automatically evaluates usable stock against minimum thresholds.
- Computes replenishment quantity needed to reach configured `target_stock`.
- Generates draft purchase order with line-item cost estimations.
- **Duplicate Prevention:** Prevents creating duplicate drafts for ingredients already in a pending order.

### F4 — Purchase-Order Approval
- Managers review reorder drafts with complete stock context (current stock, threshold, target).
- Managers can adjust order quantities before authorizing.
- Modal approval and rejection workflows with mandatory manager decision notes.
- Only approved orders are authorized for supplier dispatch.

### F5 — Physical Stock Reconciliation
- Staff submit physical stock count audits with selective ingredient row toggling.
- Real-time client-side variance calculation: surplus (🟢 `+X.XX`), shortage (🔴 `-X.XX`), or balanced (⚪ `0.00`).
- Manager approval posts atomic stock adjustments; rejection preserves inventory intact.
- Complete decision trail with timestamps and reviewer notes.

### F6 — Waste Reporting and Approval
- Staff report damaged, spoiled, or expired ingredients linked to specific batches.
- Auto-calculates estimated financial loss in BDT (`quantity × unit_cost`).
- Manager reviews and approves, deducting stock atomically from inventory and batch records.

---

## 🛠️ Tech Stack

| Layer | Technology |
|---|---|
| **Backend** | PHP 8.4, Laravel 11 (MVC Architecture) |
| **Frontend** | Blade Templates, Bootstrap 5, Font Awesome 6, Vanilla JS |
| **Database** | SQLite (development/demonstration) & MySQL compatible |
| **Business Logic** | Dedicated Domain Service Classes (`SaleService`, `ReorderService`, `PurchaseOrderService`, `StockReconciliationService`, `WasteReportService`, `StockMovementService`, `SubstitutionService`, `SupplierReturnService`, `SupplierLedgerService`, `SupplierPerformanceService`) |
| **Testing** | PHPUnit 11 feature tests on in-memory SQLite |

---

## 🚀 Setup & Installation

```bash
# 1. Clone repository
git clone https://github.com/zhnverse/Restaurant-Supply-Chain-and-Inventory-Hub.git
cd Restaurant-Supply-Chain-and-Inventory-Hub

# 2. Install dependencies
composer install

# 3. Environment configuration
cp .env.example .env
php artisan key:generate

# 4. Migrate database & seed complete sample data
touch database/database.sqlite
php artisan migrate --seed

# 5. Start development server
php artisan serve
```

Visit: **http://localhost:8000**

### 🔑 Demo Credentials
| Role | Email | Password |
|---|---|---|
| **Manager** | `manager@restaurant.com` | `password` |
| **Staff** | `staff1@restaurant.com` | `password` |

*(Or use the 1-click Quick Login buttons on the `/login` screen. Quick login only works when `APP_ENV=local`.)*

---

## 👥 Prepared By
- **Md Zahid Hasan Nerob** (ID: 24341207)
- **Kumar Shagata Biswas** (ID: 23301563)
- **Shuddho Sadik** (ID: 19301025)

---

## 🚀 Procurement, Delivery & Invoices (F7–F15)

- **F7 — Supplier quotations** (`/quotations`): managers open a procurement request; quotations are listed cheapest first with the lowest total and earliest delivery flagged; awarding one closes the request.
- **F8 — Recurring orders** (`/recurring-orders`): weekly or monthly schedules that can be edited, paused and resumed. A due schedule creates one draft PO and moves to its next date. Runs daily at 00:05 via `php artisan schedule:work`, or with **Generate due drafts now**.
- **F9 — Goods receipts** (`/delivery-receipts`): for each line of a delivered order, accepted + damaged + missing must equal the ordered quantity. Only accepted goods enter stock, as a new batch.
- **F10 — Order tracking** (`/order-tracking`): only the next status is allowed (Approved → Accepted → Packing → Dispatched → Delivered → Reconciled), each change is kept in a timeline.
- **F11 — Supplier pricing** (`/supplier-pricing`): quantity price tiers per supplier and ingredient. A purchase order line takes the matching tier price and keeps it.
- **F12 — Deliveries** (`/deliveries`): assign a dispatched order to a delivery person; a delivery photo marks it delivered. Stock only changes at the goods receipt.
- **F13 — Recipe margins** (`/recipe-margins`): ingredient cost and gross margin per dish; dishes under the manager-set target are flagged.
- **F14 — Invoice disputes** (`/disputes`): open a dispute on a recorded invoice, exchange messages with evidence files, and resolve it. An open dispute blocks ledger posting; resolving can accept a discrepancy invoice.
- **F15 — Invoice matching** (`/invoice-matching`): invoice lines are checked against PO prices and accepted receipt quantities; discrepancies block settlement.

### Additional setup

```bash
php artisan migrate
php artisan storage:link   # delivery photos and dispute evidence
```

---

## 🚀 Inventory Control, Finance & Analytics (F16–F20)

Sidebar section **Inventory Control & Analytics**:

- **F16 — Supplier account ledger** (`/ledger`): post matched invoices as charges, record payments, see each supplier's statement and outstanding balance. Each invoice, payment reference and return credit can be posted only once (unique `posting_key`). Invoices with matching discrepancies (F15) cannot be posted. Payments cannot exceed the outstanding balance.
- **F17 — Supplier returns and credits** (`/returns`): request → manager approval → dispatch → supplier credit. Stock leaves only at dispatch; the credit is posted to the F16 ledger and does not touch stock. You cannot return more than was accepted minus open returns.
- **F18 — Ingredient substitution** (`/substitutions`): managers define alternatives with a conversion ratio. Staff check a sale; if short, they request approval. On approval the sale is recorded, using all available original stock and the substitute for the shortage only.
- **F19 — Supplier performance** (`/analytics/suppliers`): on-time rate (delivered on or before the expected date set at PO approval) and accepted-quantity rate from goods receipts, filtered by supplier and delivery period.
- **F20 — Stock movement traceability** (`/inventory/traceability`): every stock change (batch registration, goods receipt, sale, substitution, waste, count adjustment, return) is logged with its source record. Pick an ingredient, optionally a batch and a period, to see opening balance, movements and closing balance.

### Upgrading an existing database

```bash
php artisan migrate
```

The `stock_movements` migration writes opening balances for existing stock, so history starts from today's figures.

## 🧪 Running the tests

```bash
php artisan test        # or: vendor/bin/phpunit
```

Tests run on in-memory SQLite and need the PHP extensions `dom`, `mbstring`, `xml` and `xmlwriter`.

## 📦 Third-party packages and services

| Package / service | Purpose |
|---|---|
| `laravel/framework` 11 | MVC framework, Eloquent ORM, validation, routing |
| `laravel/tinker` | Interactive console (development only) |
| `phpunit/phpunit`, `fakerphp/faker`, `mockery/mockery` | Testing (development only) |
| Bootstrap 5, Font Awesome 6 (CDN) | UI styling and icons |

No package implements an assessed feature.

## ⚠️ Known limitations

- Suppliers and delivery personnel are names typed into records, not user accounts; supplier-side actions (quotations, status updates, proof of delivery) are entered by restaurant users. So "only approved orders become visible to suppliers" (F4) is not enforced by a supplier login.
- One restaurant only, even though tables have a `restaurant_id` column.
- A stock-count surplus (F5) is added as unbatched stock; a shortage is taken from batches, earliest expiry first.
- An invoice in discrepancy that a manager accepts through a dispute (F14) is not checked against goods already billed on another invoice, so in that case the same goods could still become payable twice.
