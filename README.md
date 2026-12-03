# 🍽️ Restaurant Supply Chain and Inventory Hub

**CSE470 — Software Engineering | Section 9 | BRAC University**

A comprehensive restaurant inventory management & procurement system built with **Laravel 11**, **Bootstrap 5**, and **SQLite**.

👉 **Live GitHub Repository:** [https://github.com/zhnverse/Restaurant-Supply-Chain-and-Inventory-Hub](https://github.com/zhnverse/Restaurant-Supply-Chain-and-Inventory-Hub)

---

## 📋 Implemented Features (6 Features + Auth System)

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
| **Business Logic** | Dedicated Domain Service Classes (`SaleService`, `ReorderService`, `PurchaseOrderService`, `StockReconciliationService`, `WasteReportService`) |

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

*(Or use the 1-click Quick Login buttons on the `/login` screen)*

---

## 👥 Prepared By
- **Md Zahid Hasan Nerob** (ID: 24341207)
- **Kumar Shagata Biswas** (ID: 23301563)
- **Shuddho Sadik** (ID: 19301025)

---

## 🚀 Extended Features (F7–F15)

The extended feature modules are available from the new **Procurement & Finance · F7–F15** sidebar section:

- **F7 — Supplier quotation comparison and award:** create procurement requests, submit supplier quotations, compare quoted totals and delivery dates, and award one quotation per request.
- **F8 — Recurring purchase scheduling:** create weekly/monthly schedules, pause/resume them, and generate due draft purchase orders. The Laravel scheduler runs `orders:generate-recurring` daily at 00:05.
- **F9 — Delivery receipt and discrepancy handling:** record accepted, damaged and missing quantities against PO lines. Only accepted quantities increase ingredient stock and create a batch record.
- **F10 — Controlled order-status tracking:** enforce Approved → Accepted → Packing → Dispatched → Delivered → Reconciled transitions and retain a status history.
- **F11 — Supplier volume-based pricing:** maintain quantity price tiers. Manual PO creation uses the highest qualifying tier and snapshots that unit price onto the PO item.
- **F12 — Delivery assignment and proof of delivery:** assign dispatched orders to a delivery person and upload image evidence with delivery notes and timestamp.
- **F13 — Recipe cost and margin analysis:** roll up current ingredient costs from each dish recipe and compare them with selling price. The initial low-margin warning threshold is 20%.
- **F14 — Invoice-linked dispute handling:** open invoice disputes, exchange messages, attach evidence and record manager resolution.
- **F15 — Three-way invoice matching:** compare invoice unit prices with approved PO prices and invoiced quantities with accepted receipt quantities. Discrepancies are flagged and not marked matched.

### Additional setup for F7–F15

Run the new migration after updating the project:

```bash
php artisan migrate
php artisan storage:link
```

To process recurring schedules automatically, keep Laravel's scheduler running on the host. For local development, run:

```bash
php artisan schedule:work
```

You can also use **Generate due drafts now** from the Recurring Orders page. Uploaded delivery proof and dispute evidence are stored on Laravel's public disk.

**Important implementation notes:** F7–F15 use the project's existing single-restaurant data model and supplier names as entered records; a separate supplier portal/account role was not present in the F1–F6 starter project. Invoice matching currently compares each submitted invoice line with its linked PO line and accepted receipt quantity. The initial margin alert threshold is 20% and can be changed in `resources/views/features/page.blade.php`.
