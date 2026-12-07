**CSE470: Software Engineering**

**Software Requirements Specification (SRS)**

*End-of-Semester Submission Template*

*\[Fill in every field below. Replace all bracketed instructions with your own content before submission. Delete this instructions line and all other bracketed instruction lines before you submit.\]*

# Restaurant Supply Chain and Inventory Hub 

Prepared By

| Student ID | Name |
| :---: | :---: |
| 23301563 | Kumar Shagata Biswas |
| 19301025 | Shuddho Sadik |
| 24341207 | Md Zahid Hasan Nerob |
|  |  |

Project Information

| Section | 9 |
| :---- | :---- |
| Section Faculty | SADA |
| GitHub Repository Link | https://github.com/zhnverse/Restaurant-Supply-Chain-and-Inventory-Hub |
| Tech Stack Used | PHP 8.4, Laravel 11, Blade, Bootstrap 5, SQLite / MySQL |

# **1\. Introduction**

## **1.1 Purpose**

The document explains the architecture, interfaces , requirements, constraints and verification plan that's needed for the Restaurant Supply chain and Inventory hub. This will help the restaurant manage ingredient inventory, procurement, supply deliveries and also record purchasing through connected and traceable workflows.

## **1.2 Scope**

This project will serve the restaurant managers, inventory staff, suppliers, a system administrator and delivery personnel. It will also support recipe-based stock deduction, expiry monitoring, purchasing and approval, supplier quotations, delivery reconciliation, operational reporting and invoice checking.

The proposed implementation will support multiple restaurant accounts, each representing one outlet. Cross branch transfers, live GPS tracking, route optimisation, online payment processing, AI forecasting, customer food ordering and full accounting or tax compliance are outside the project scope. Sales will be entered manually rather than  imported from an external point-of-sale system.

# **2\. Overall Description**

## **2.1 Product Perspective**

The application will be a standalone web application connecting restaurant inventory operations with supplier procurement and fulfilment. A shared relational database will link recipes, ingredient batches, purchase orders, receipts, invoices, and stock movements. It will replace disconnected spreadsheets and informal messages with structured records and controlled workflows. 

## **2.2 Product High-Level Summary**

Inventory Control: Maintain usable stock through recipe deduction, stock counts, waste approval, and expiry   rules and traceable movements.

Procurement: Generate replenishment drafts, approve purchasing, evaluate quotations, schedule recurring orders, and apply supplier pricing. 

Delivery operations:Track  orders, collect delivery data ,assign deliveries and register accepted goods. 

Financial control : Maintain supplier balances, process return credits, check invoices and document invoice disputes. 

Operational analysis : Calculate recipe costs and margins, and assess supplier performance. 

## 

## 

## 

## 

## 

## **2.3 Users and Characteristics**

|  Actor |  Role and permissions |
| :---- | :---- |
| Restaurant Manager | Manages restaurant settings and recipes; approves purchases, stock adjustments, waste, substitutions, and returns; reviews financial and operational reports. |
| Inventory Staff | Records sales, physical counts, waste reports, and delivery receipts for their assigned restaurant. Cannot approve their own restricted requests. |
| Supplier | Manages its own offerings and price tiers, submits quotations, processes approved orders, assigns deliveries, submits invoices, and responds to disputes and returns. |
| Delivery Personnel | Views assigned deliveries and records delivery evidence. Cannot modify order prices or approve received inventory. |
| System Administrator | Manages accounts and role assignments and reviews security/audit records. Administrative access is supporting functionality, not a separately counted feature. |
| Scheduled System Process | Checks expiry thresholds, reorder conditions, and due recurring orders. It is an automated process rather than a human user. |

Every restaurant and supplier must be restricted to its authorised records.

## **2.4 Operating Environment**

The application will run on desktop and mobile browsers. The server will need a PHP environment compatible with the selected Laravel version, MySQL, file storage for attachments and a configured scheduler

Development and assessment will use a local server. If we wanted to develop it remotely it would require HTTPS and database connectivity. In the documented repository README exact runtime versions and setup commands will be documented. 

## **2.5 Design and Implementation Constraints**

**Primary stack:** PHP, Laravel, Blade, Bootstrap, and MySQL.

**MVC structure:** Eloquent models in app/Models, Blade views in resources/view, and controllers in app/Http/Controllers.

**Business logic:** Reusable inventory, purchasing, matching, and ledger logic will be placed in service classes rather than embedded in views or oversized controllers.

**Validation and authorisation:** Request validation and role/resource policies will control submitted data and permitted actions.

**Prohibited technologies:** No MERN stack or constituent-stack combination will be used. No Python framework will implement the main backend.

**AI component:** None proposed. Demand and replenishment calculations will use explicit rules.

**External packages:** No ready-made inventory, procurement, or accounting module will implement an assessed feature on the team’s behalf.

**Faculty exceptions:** None requested or recorded.

**Feature approval:** The 20 proposed features remain subject to faculty approval.

## **2.6 Assumptions and Dependencies (Optional)**

1.Restaurant staff enter accurate sales, stock counts, receipt information and raw materials availability.

2.Each ingredient has one base unit, such as grams, millilitres, or pieces. Purchasing units are converted using defined conversion factors.

3.Each purchase order belongs to one restaurant and one supplier.

4.Financial calculations use BDT and decimal monetary values.

5.Scheduling depends on the application scheduler running successfully.

6.Payments are recorded manually; the application does not transfer money.

7.Notifications are displayed inside the application; email and SMS are not required.

8.Approved order prices remain fixed even if the supplier later changes its catalogue prices.

# **3\. System Architecture**

## **3.1 Architectural Overview**

```mermaid
flowchart LR
    U[Browser] -->|HTTP request| R[routes/web.php<br>auth + manager middleware]
    R --> C[Controllers<br>validate input, call a service,<br>choose a view]
    C --> S[Services<br>business rules + DB transactions<br>e.g. SaleService, GoodsReceiptService,<br>SupplierLedgerService]
    S --> M[Eloquent Models<br>Ingredient, PurchaseOrder, StockMovement, ...]
    M --> D[(SQLite / MySQL)]
    C --> V[Blade Views<br>forms, tables, alerts]
    V -->|HTML response| U
    K[Scheduler<br>orders:generate-recurring] --> S
```

A request is routed to a controller. The controller validates the input and calls one service method. Services hold the business rules (stock checks, allowed status changes, duplicate-posting checks) and run them inside database transactions. Models describe the tables and their relationships. Views only display data passed by the controller; they do not query the database. Every change to stock goes through `StockMovementService`, which writes a movement row with the record that caused it (F20).

***MVC Architecture:** Controllers handle incoming requests, manage validation and authorization, and invoke the appropriate domain services. Models define stored entities and their associations, while Views handle the presentation of forms, data tables, alerts, and reports.* 

***Transactions and Data Integrity:** Financial and stock processes rely on database transactions to ensure consistency. Every inventory adjustment generates a traceable movement log indicating its origin. To prevent duplication errors, repeating a financial posting, receipt, or approval will not duplicate its impact.* 

## **3.2 Technology Stack**

*\[List each layer of your stack (frontend, backend, database, hosting/deployment) and the specific technology used for each.\]*

| Layer | Proposed technology | Purpose |
| :---- | :---- | :---- |
| Frontend | Blade, HTML, CSS, Bootstrap, vanilla JavaScript | Forms, dashboards, tables, and responsive interaction |
| Backend | PHP and Laravel | MVC application, validation, authorisation, workflows |
| Database | MySQL | Relational records and transactional updates |
| Scheduled processing | Laravel scheduler | Expiry checks, reorder checks, recurring drafts |
| Testing | Laravel testing facilities with PHPUnit | Business-rule, authorisation, and integration tests |
| Version control | Git and GitHub | Collaborative development and sprint evidence |
| Deployment | Local assessment server; optional PHP-compatible hosting | Demonstration and access |

Laravel is proposed because it provides a visible MVC structure while supporting the relational and transactional workflows required by this project.

## **3.3 Class Diagram**

Main model classes and relationships (attributes trimmed to the important ones):

```mermaid
classDiagram
    class User { role: staff|manager|admin; isManager() }
    class Ingredient { current_stock; reorder_threshold; target_stock; cost_per_unit; usable_stock() }
    class IngredientBatch { batch_number; remaining_quantity; expiry_date }
    class StockMovement { type; quantity; balance_after; source }
    class Dish { price; checkStockAvailability() }
    class RecipeIngredient { quantity }
    class Sale { quantity; total_amount }
    class SaleDeduction { quantity_deducted }
    class IngredientSubstitution { conversion_ratio; is_active }
    class SubstitutionRequest { status }
    class StockReconciliation { status }
    class WasteReport { reason; estimated_loss; status }
    class PurchaseOrder { po_number; supplier; status; expected_delivery_date; delivered_at; nextStatus() }
    class PurchaseOrderItem { quantity; unit_cost }
    class OrderStatusHistory { from_status; to_status }
    class ProcurementRequest { status }
    class Quotation { total_amount; delivery_date; status }
    class RecurringOrderSchedule { frequency; next_run_at; items }
    class SupplierProduct { supplier }
    class SupplierPriceTier { minimum_quantity; unit_price }
    class DeliveryAssignment { delivery_person; status }
    class DeliveryProof { file_path; delivered_at }
    class GoodsReceipt { receipt_number }
    class GoodsReceiptItem { accepted; damaged; missing; returnableQuantity() }
    class SupplierInvoice { match_status; isSettlementEligible() }
    class InvoiceDispute { status; resolution }
    class DisputeMessage { message; attachment_path }
    class SupplierReturn { status; quantity; credit_amount }
    class SupplierLedgerEntry { entry_type; amount; posting_key }

    Ingredient "1" --> "*" IngredientBatch
    Ingredient "1" --> "*" StockMovement
    IngredientBatch "1" --> "*" StockMovement
    Dish "1" --> "*" RecipeIngredient
    RecipeIngredient "*" --> "1" Ingredient
    Sale "*" --> "1" Dish
    Sale "1" --> "*" SaleDeduction
    IngredientSubstitution "*" --> "2" Ingredient : original, substitute
    SubstitutionRequest "*" --> "1" Dish
    SubstitutionRequest "0..1" --> "1" Sale
    WasteReport "*" --> "1" Ingredient
    WasteReport "*" --> "0..1" IngredientBatch
    PurchaseOrder "1" --> "*" PurchaseOrderItem
    PurchaseOrderItem "*" --> "1" Ingredient
    PurchaseOrder "1" --> "*" OrderStatusHistory
    PurchaseOrder "1" --> "*" DeliveryAssignment
    DeliveryAssignment "1" --> "*" DeliveryProof
    PurchaseOrder "1" --> "*" GoodsReceipt
    GoodsReceipt "1" --> "*" GoodsReceiptItem
    GoodsReceiptItem "*" --> "1" PurchaseOrderItem
    ProcurementRequest "1" --> "*" Quotation
    SupplierProduct "*" --> "1" Ingredient
    SupplierProduct "1" --> "*" SupplierPriceTier
    PurchaseOrder "1" --> "*" SupplierInvoice
    SupplierInvoice "1" --> "*" InvoiceDispute
    InvoiceDispute "1" --> "*" DisputeMessage
    GoodsReceiptItem "1" --> "*" SupplierReturn
    SupplierLedgerEntry "*" --> "0..1" SupplierInvoice : source
    SupplierLedgerEntry "*" --> "0..1" SupplierReturn : source
    StockMovement "*" --> "1" User
```

# **4\. Requirements and Features**

List every requirement and its associated feature(s) below. Per the Project Outline (Section 3.2.1), all CRUD operations on the same entity by the same actor using the same logic count as ONE feature — do not split them. A minimum of 20 features is required.

*\[Replace the sample row with your own rows. Add as many rows as needed. Each Feature ID should be unique (F1, F2, F3…) and referenced consistently across this document and your Git commit history.\]*

| Req. ID | Requirement | Feature Description | Actor | MVC Components Touched | Sprint Completed | Status |
| :---- | :---- | :---- | :---- | :---- | :---- | :---- |
| R1 (F1) | Recipe-based inventory deduction | Define ingredient quantities for each dish. Recording a sale deducts the required quantities automatically. Reject transaction if usable stock is insufficient. | Inventory Staff / Cashier | Model: Dish, RecipeIngredient, Sale, SaleDeduction; View: dishes/{index,create}, sales/{index,create}; Controller: DishController, SaleController, SaleService | Sprint 1 | Done |
| R2 (F2) | Batch expiry monitoring | Record ingredient batches with expiry dates. Display expired and soon-to-expire batches using a configurable warning window. Exclude expired stock from usable inventory. | Inventory Staff / Manager | Model: IngredientBatch, Ingredient; View: batches/{index,create}; Controller: BatchController | Sprint 1 | Done |
| R3 (F3) | Automatic reorder drafting | When usable stock falls below its threshold, calculate quantity needed to reach target level and generate draft purchase order. Prevent duplicate drafts. | Scheduled System Process / Manager | Model: PurchaseOrder, PurchaseOrderItem, Ingredient; View: purchase-orders/{index,create,show}; Controller: PurchaseOrderController, ReorderService | Sprint 1 | Done |
| R4 (F4) | Purchase-order approval | Managers review, adjust, approve, or reject reorder drafts. Only approved orders become visible to suppliers. Preserve decision and reason. | Restaurant Manager | Model: PurchaseOrder, PurchaseOrderItem; View: purchase-orders/show; Controller: PurchaseOrderController, PurchaseOrderService | Sprint 1 | Done |
| R5 (F5) | Physical stock reconciliation | Staff submit physical stock counts. System calculates differences from recorded stock, and managers review, approve, or reject proposed adjustments. Approved adjustments update actual stock. | Inventory Staff (Submit), Restaurant Manager (Approve/Reject) | Model: StockReconciliation, StockReconciliationItem, Ingredient; View: stock-reconciliations/{index,create,show}; Controller: StockReconciliationController, StockReconciliationService | Sprint 1 | Done |
| R6 (F6) | Waste reporting and approval | Staff report damaged or spoiled ingredients against a batch. Approved reports deduct stock and record reason, quantity, and estimated financial loss. | Inventory Staff (Report), Restaurant Manager (Approve/Reject) | Model: WasteReport, Ingredient, IngredientBatch; View: waste-reports/{index,create,show}; Controller: WasteReportController, WasteReportService | Sprint 1 | Done |
| R7 (F7) | Supplier quotation comparison and award | Managers issue procurement request. Suppliers submit quotations, and managers compare totals and delivery dates before awarding one quotation. | Restaurant Manager / Supplier | Model: ProcurementRequest, Quotation; View: quotations/index; Controller: QuotationController, QuotationService | Sprint 3 | Implemented |
| R8 (F8) | Recurring purchase scheduling | Managers configure weekly or monthly supply orders. System creates a draft when an order becomes due; schedules can be paused or modified. | Restaurant Manager | Model: RecurringOrderSchedule, PurchaseOrder; View: recurring-orders/index; Controller: RecurringOrderController, RecurringOrderService, orders:generate-recurring command | Sprint 3 | Implemented |
| R9 (F9) | Delivery receipt and discrepancy handling | Staff compare delivered quantities with order, record accepted/damaged/missing quantities, and generate goods receipt. Only accepted goods increase stock. | Inventory Staff | Model: GoodsReceipt, GoodsReceiptItem, IngredientBatch; View: delivery-receipts/index; Controller: DeliveryReceiptController, GoodsReceiptService | Sprint 2 | Implemented |
| R10 (F10) | Controlled order-status tracking | Show order timeline and enforce permitted transitions: Approved → Accepted → Packing → Dispatched → Delivered → Reconciled. | Restaurant Manager / Supplier / Delivery Staff | Model: OrderStatusHistory, PurchaseOrder; View: orders/tracking; Controller: OrderTrackingController, OrderStatusService | Sprint 2 | Implemented |
| R11 (F11) | Supplier volume-based pricing | Suppliers maintain product offerings and quantity-based price tiers. System selects applicable price and preserves agreed price on approved order. | Supplier / System | Model: SupplierProduct, SupplierPriceTier; View: supplier/pricing; Controller: SupplierPricingController, SupplierPricingService | Sprint 3 | Implemented |
| R12 (F12) | Delivery assignment and proof of delivery | Suppliers assign dispatched orders to delivery personnel. Assigned personnel upload delivery evidence and record delivery time. | Delivery Personnel / Supplier | Model: DeliveryAssignment, DeliveryProof; View: deliveries/index; Controller: DeliveryController, DeliveryService | Sprint 3 | Implemented |
| R13 (F13) | Recipe cost and margin analysis | Calculate ingredient cost per dish and gross margin using current recorded ingredient costs and selling prices. Flag dishes below margin target. | Restaurant Manager | Model: Dish, RecipeIngredient, Setting; View: analysis/margins; Controller: CostAnalysisController, RecipeCostService | Sprint 4 | Implemented |
| R14 (F14) | Invoice-linked dispute handling | Open a dispute against an invoice, exchange messages, attach evidence, and record resolution in dedicated thread. | Restaurant Manager / Supplier | Model: InvoiceDispute, DisputeMessage, SupplierInvoice; View: disputes/{index,show}; Controller: DisputeController, DisputeService | Sprint 4 | Implemented |
| R15 (F15) | Three-way invoice matching | Compare invoice lines against approved purchase-order prices and accepted receipt quantities; flag discrepancies and block settlement eligibility. | Restaurant Manager | Model: SupplierInvoice, SupplierInvoiceItem, GoodsReceiptItem; View: invoices/match; Controller: InvoiceMatchingController, InvoiceMatchingService | Sprint 4 | Implemented |
| R16 (F16) | Supplier account ledger | Record invoice charges, manual payment entries, and approved credits; calculate outstanding balances and prevent duplicate financial postings. | Restaurant Manager | Model: SupplierLedgerEntry, SupplierInvoice; View: ledger/index; Controller: SupplierLedgerController, SupplierLedgerService | Sprint 4 | Implemented |
| R17 (F17) | Supplier return and credit workflow | Request return of previously accepted goods, obtain approval, record dispatch, and apply supplier-confirmed credit without double deducting stock. | Inventory Staff / Manager / Supplier | Model: SupplierReturn, GoodsReceiptItem; View: returns/index; Controller: SupplierReturnController, SupplierReturnService | Sprint 4 | Implemented |
| R18 (F18) | Ingredient substitution during shortages | Configure approved alternatives and conversion ratios. When ingredient is insufficient, obtain manager approval to use and deduct available substitute. | Inventory Staff / Manager | Model: IngredientSubstitution, SubstitutionRequest, SubstitutionRequestItem; View: substitutions/index; Controller: SubstitutionController, SubstitutionService | Sprint 2 | Implemented |
| R19 (F19) | Supplier performance evaluation | Calculate on-time delivery and accepted-quantity rates from completed orders, with filters by supplier and reporting period. | Restaurant Manager | Model: PurchaseOrder, GoodsReceiptItem; View: analytics/suppliers; Controller: SupplierPerformanceController, SupplierPerformanceService | Sprint 4 | Implemented |
| R20 (F20) | Inventory movement traceability | Reconstruct ingredient batch stock history from receipts, sales, waste, returns, and adjustments; show opening balance, movements, closing balance, and sources. | Inventory Staff / Manager | Model: StockMovement; View: inventory/traceability; Controller: StockTraceabilityController, StockMovementService | Sprint 2 | Implemented |

## **4.1 Feature Count Summary**

| Minimum features required (per Project Outline, Section 7\) | 20 |
| :---- | :---- |
| Total features listed in Section 4 above | 20 |
| Total features fully completed (“Done” per Section 7.2 of the Project Outline) | 6 (F1, F2, F3, F4, F5, F6) |

# **5\. External Interface Requirements (Optional)**

| Interface Type | Description |
| :---- | :---- |
| User Interface |  |
| Hardware Interface |  |
| Software Interface (APIs, third-party services) |  |
| Communication Interface |  |

# **6\. Non-Functional Requirements (Optional)**

| Category | Requirement |
| :---- | :---- |
| Performance |  |
| Security |  |
| Usability |  |
| Reliability / Availability |  |
| Scalability |  |

# **7\. Sprint History and Review Ceremony Log**

Record the goals and attainment shared during each weekly sprint review ceremony, per Section 7.1 of the Project Outline.

| Sprint | Goals Set (Start of Week) | Attainment Reported (End of Week) | Features Completed This Sprint |
| :---- | :---- | :---- | :---- |
| Sprint 1 | 1. Setup Laravel 11 MVC foundation, migrations, SQLite/MySQL configuration.<br>2. Build complete Authentication & Role-based Access system (Manager vs Staff).<br>3. Implement core inventory features: Recipe-based deduction (F1), Batch expiry tracking (F2), Auto reorder drafts (F3), Purchase order approval (F4), Physical reconciliation (F5), and Waste reporting (F6).<br>4. Establish transactional integrity and clean Bootstrap 5 UI. | 1. Foundation and database schema successfully established.<br>2. Authentication system operational with test accounts and route guards.<br>3. All 6 target core features (F1 to F6) fully implemented with database transactions, business logic services, and interactive views.<br>4. 100% test cases passed; atomic commits pushed to GitHub repository. | F1, F2, F3, F4, F5, F6 |
| Sprint 2 | 1. Implement Delivery receipt & discrepancy handling (F9).<br>2. Build Controlled order-status tracking timeline (F10).<br>3. Implement Ingredient substitution during kitchen shortages (F18).<br>4. Implement Inventory movement traceability log (F20). | *Scheduled for Sprint 2 review* | In Progress |
| Sprint 3 | 1. Build Supplier quotation comparison and award (F7).<br>2. Build Recurring purchase order scheduling (F8).<br>3. Implement Supplier volume-based tiered pricing (F11).<br>4. Implement Delivery assignment and proof of delivery (F12). | *Scheduled for Sprint 3 review* | Planned |
| Sprint 4 | 1. Recipe cost and gross margin analysis (F13).<br>2. Invoice dispute management thread (F14).<br>3. Three-way invoice matching against POs and receipts (F15).<br>4. Supplier ledger and financial balance tracking (F16).<br>5. Supplier return and credit workflow (F17).<br>6. Supplier performance metrics (F19). | *Scheduled for Sprint 4 review* | Planned |

## **7.1 Deviations and Lessons Learned**

- **Sprint 1 Attainment:** Completed all 6 core inventory and procurement features ahead of schedule. Initially planned F5 & F6, but expanded to include F1–F4 and full role authentication to establish a cohesive, testable end-to-end inventory cycle for initial evaluation.
- **Correction (7 Dec 2026):** The Sprint 1 attainment above says route guards were in place and all test cases passed. A later review found that application routes had no `auth` middleware, there were no automated tests, and submitting or approving a stock count (F5) or a waste report (F6) failed with a server error because `StockReconciliationController` and `WasteReportController` used `Auth` without importing it. These were fixed on 7 Dec 2026 and are now covered by automated tests (see Section 8).
- **Academic Tag Removal:** Cleaned UI views by removing explicit academic `(F1)` labels to ensure the web application presents a realistic, enterprise-grade user interface while retaining feature traceability in documentation.

# **8\. Testing Summary**

| Feature | Test Case / Scenario | Expected Result | Status |
| :--- | :--- | :--- | :--- |
| F1 - Recipe-Based Inventory Deduction | Record sale of 2 portions of Beef Burger (requires 0.40 kg Beef Patty, 2 Burger Buns). | Usable stock deducted atomically across earliest active batches (FIFO). Sale deduction logged. | Passed |
| F1 - Recipe-Based Inventory Deduction | Attempt sale when usable stock of an ingredient is below required recipe quantity. | Transaction rejected with clear error message; no partial deduction recorded. | Passed |
| F2 - Batch Expiry Monitoring | View batches with warning filter set to 7 days; ingredient has one expired batch and one fresh batch. | Expired batch highlighted with danger badge; expired quantity excluded from usable inventory calculation. | Passed |
| F3 - Automatic Reorder Drafting | Usable stock of Chicken Breast drops below minimum threshold (10 kg). Run auto-draft. | Draft Purchase Order generated with required replenishment quantity to target level (30 kg). Duplicate draft prevented if one already pending. | Passed |
| F4 - Purchase-Order Approval | Manager reviews draft PO, adjusts item quantities, and clicks Approve. | Status transitions from `draft` to `approved`; approved timestamp and manager ID saved. Audit record preserved. | Passed |
| F4 - Purchase-Order Approval | Manager rejects PO draft with rejection reason note. | Status updated to `rejected`; reason stored; PO excluded from supplier visibility. | Passed |
| F5 - Physical Stock Reconciliation | Submit physical count with surplus (+2.5 kg) and shortage (-2.5 kg). Manager reviews and approves. | Inventory stock updated by exact variances via DB transaction. Audit trail recorded. | Passed |
| F5 - Physical Stock Reconciliation | Manager rejects a count with large unexplained variance. | Stock remains unchanged; rejection note saved and displayed. | Passed |
| F6 - Waste Reporting & Approval | Staff submits waste report (damaged/spoiled) with quantity and reason. | Loss auto-calculated (cost × quantity); status set to pending. | Passed |
| F6 - Waste Reporting & Approval | Manager approves waste report. | Stock deducted from ingredient and batch; financial loss recorded in BDT. | Passed |
| F6 - Waste Reporting & Approval | Staff attempts to report waste exceeding current available stock. | Client-side & server-side validation error prevents submission. | Passed |
| F1 - Recipe-Based Inventory Deduction | Sale of 2 burgers when beef stock is 3 and 4 is needed (HTTP). | Error shown; no sale; no stock changed. | Passed (automated: InventoryCoreTest) |
| F2 - Batch Expiry Monitoring | Register a batch, then let it expire. | Stock +30 with a movement row; usable stock 0 once expired; shown under the Expired filter only. | Passed (automated: InventoryCoreTest) |
| F3 - Automatic Reorder Drafting | Rice 5 (threshold 10, target 30); run auto-draft twice. | One draft with 25 rice; second run creates nothing. | Passed (automated: InventoryCoreTest) |
| F4 - Purchase-Order Approval | Manager lowers quantity 10 → 4 and approves; then tries to reject. | Approved, total 400, approver and expected date saved; rejection of an approved order refused. | Passed (automated: InventoryCoreTest) |
| F5 - Physical Stock Reconciliation | Count 17 against 20 recorded, approve; then count 5 and reject. | Stock and batch total 17; rejected count changes nothing. | Passed (automated: InventoryCoreTest) |
| F6 - Waste Reporting & Approval | Waste 11 of 10; batch of another ingredient; 2 spoiled from own batch approved by manager. | First two refused; staff cannot approve; manager approval leaves stock 8 and batch 8, loss ৳180. | Passed (automated: InventoryCoreTest) |
| F7 - Quotation Comparison | Three quotations; award the fastest; then quote or award again. | Cheapest and earliest flagged; one awarded, two not awarded; request closed to more quotes and awards; staff cannot award. | Passed (automated: ProcurementTest) |
| F8 - Recurring Scheduling | Weekly schedule due today; run from page twice and from the console command. | One draft (12 × ৳90 = ৳1080); next run moves one week. Paused schedule skipped; edit changes frequency and items. | Passed (automated: ProcurementTest) |
| F11 - Volume Pricing | Tiers 1+ ৳50, 10+ ৳45, 50+ ৳40; order 20; then change catalogue. | Prices 50/45/40 at 5/49/50; order line gets ৳45 and keeps it after the catalogue changes; duplicate tier minimums refused. | Passed (automated: ProcurementTest) |
| F12 - Delivery Assignment & Proof | Assign a dispatched order, assign again, upload proof twice; assign an undispatched order. | One open assignment; proof stored and order delivered with time; stock unchanged until receipt; second proof and early assignment refused. | Passed (automated: DeliveryAndInvoiceTest) |
| F13 - Recipe Margins | Pizza price 100, cost 60; target 20% then 45%. | 40% margin; not flagged at 20%, flagged at 45%; staff cannot change the target. | Passed (automated: DeliveryAndInvoiceTest) |
| F14 - Invoice Disputes | Dispute a discrepancy invoice, add evidence, resolve accepting the invoice; second dispute on an invoice. | Thread stores author and file; staff cannot resolve; no messages after resolution; invoice becomes payable; second open dispute refused. | Passed (automated: DeliveryAndInvoiceTest) |
| F15 - Three-Way Matching | Bill 10 when 8 accepted; bill ৳22 when PO says ৳20; bill exactly. | First two marked discrepancy with the failing check shown; exact bill matched; open dispute blocks posting. | Passed (automated: DeliveryAndInvoiceTest) |
| F9 - Delivery Receipt | Accepted + damaged + missing does not add up; receipt before delivery. | Both refused; no stock change. | Passed (automated: OrderTrackingTest) |
| F10 - Order-Status Tracking | Move an approved order through accepted → packing → dispatched → delivered. | Each step accepted; `delivered_at` stamped. (Regression: the old enum CHECK constraint rejected these statuses.) | Passed (automated: OrderTrackingTest) |
| F10 - Order-Status Tracking | Try to jump from approved straight to dispatched. | HTTP 422; status unchanged. | Passed (automated: OrderTrackingTest) |
| F9 - Delivery Receipt | Receive 15 accepted, 3 damaged, 2 missing of 20 ordered. | Stock +15 only; one receipt movement logged; order reconciled. | Passed (automated: OrderTrackingTest) |
| F16 - Supplier Ledger | Post a matched invoice twice; post a discrepancy invoice. | First posting succeeds; second and discrepancy invoice refused; one ledger entry. | Passed (automated: SupplierReturnAndLedgerTest) |
| F16 - Supplier Ledger | Pay 400 of 1000, repeat the same reference, then pay 700. | First payment recorded; duplicate reference and overpayment refused; balance 600. | Passed (automated: SupplierReturnAndLedgerTest) |
| F17 - Supplier Returns | Request 4 of 10 accepted, approve, dispatch twice, confirm credit twice. | Stock 10 → 6 once; second dispatch and second credit refused; ledger balance 3000 − 1200 = 1800. | Passed (automated: SupplierReturnAndLedgerTest) |
| F17 - Supplier Returns | Return 9 of 8 accepted; then 5, then 4 more. | 9 refused; 5 accepted; 4 refused (only 3 left). | Passed (automated: SupplierReturnAndLedgerTest) |
| F18 - Ingredient Substitution | 2 × dish needing 10 butter with 4 butter; rule 1 butter = 0.8 ghee; manager approves. | No stock change before approval; after: butter 0, ghee 20 − 4.8 = 15.2, sale linked. | Passed (automated: SubstitutionTest) |
| F18 - Ingredient Substitution | Reject request; substitute also short; stock ran out before approval; ingredient as its own substitute. | No sale and no stock change; request refused; approval refused and stays pending; validation error. | Passed (automated: SubstitutionTest) |
| F19 - Supplier Performance | Supplier A: one on-time order (100/100 accepted), one late (80/100). Supplier B: no expected date. | A: 50% on time, 90% accepted. B: on-time "no expected dates", 100% accepted. Supplier and date filters applied. | Passed (automated: SupplierPerformanceTest) |
| F20 - Movement Traceability | Receipt 100, sell 30, approve 5 waste. | Movements receipt/sale/waste; in +100, out −35; closing = current stock 65. | Passed (automated: StockTraceabilityTest) |
| F20 - Movement Traceability | History from yesterday when stock arrived 10 days ago. | Opening 50, one movement, closing 40. | Passed (automated: StockTraceabilityTest) |
| F1/F2 - Expired batches | Sell when an expired batch exists. | Expired batch untouched; only usable stock consumed. (Fix: FIFO used to consume expired batches first.) | Passed (automated: StockTraceabilityTest) |
| Security | Guest opens `/`; staff approves a PO or creates a substitution rule; quick login outside local. | Redirect to login; HTTP 403 and no change; HTTP 404. | Passed (automated: AuthorizationTest) |

# **9\. AI Tool Usage Disclosure**

Per Section 8 & 8.1 of the Project Outline and Development Guidelines, the use of AI development tools is transparently disclosed below:

1. **AI Tools Used:** Antigravity AI Assistant (Google DeepMind).
2. **Purpose of Use:**
   - Architecture and scaffolding assistance for Laravel 11 MVC structure, migrations, and Eloquent relationships.
   - Refactoring and optimizing domain logic into dedicated service classes (`app/Services/`) for clean separation of concerns.
   - Writing test case scenarios and verifying boundary conditions (insufficient stock, expired batches, duplicate draft prevention).
   - Assistance in formatting markdown documentation, SRS alignment, and Bootstrap 5 responsive UI templates.
3. **Parts Materially Influenced:**
   - Scaffolding of boilerplate migrations and seeders for initial inventory entities.
   - Initial layout structure for Blade templates.
4. **Additional AI use (7 Dec 2026): Claude Code (Anthropic, model Claude Opus 5.5).**
   - **Generated by AI:** the whole implementation of F16–F20: migrations `2026_12_07_*`, the models `StockMovement`, `IngredientSubstitution`, `SubstitutionRequest(Item)`, `SupplierReturn`, `SupplierLedgerEntry`, `GoodsReceipt(Item)`, `SupplierInvoice`, the services `StockMovementService`, `SubstitutionService`, `SupplierReturnService`, `SupplierLedgerService`, `SupplierPerformanceService`, their controllers and Blade views, the `EnsureUserIsManager` middleware, and the feature tests in `tests/Feature/`.
   - **Changed by AI in existing code:** made `purchase_orders.status` a plain string so F10 transitions work on SQLite; added `auth` middleware to all application routes and `manager` middleware to approval routes; limited quick login to the local environment; made F1 sales skip expired batches; routed every stock change in F1, F2, F5, F6 and F9 through `StockMovementService`; added an expected delivery date to F4 approval and a `delivered_at` timestamp to F10/F12.
   - **Also changed by AI on 7 Dec 2026 (second pass):** moved F7–F15 out of the single `ExtendedFeatureController` and `features/page.blade.php` into separate models, services (`QuotationService`, `RecurringOrderService`, `GoodsReceiptService`, `OrderStatusService`, `SupplierPricingService`, `DeliveryService`, `RecipeCostService`, `DisputeService`, `InvoiceMatchingService`), controllers and views; added schedule editing (F8), a manager-set margin target (F13), invoice-linked disputes that block settlement (F14/F16); fixed the missing `Auth` import that crashed F5 and F6; made F5 count shortages reduce batches; added tests for F1–F15; filled in the architecture and class diagrams in Section 3.
   - **Team review status:** *[To be completed by the team: who reviewed each part, what was changed, and confirmation that every member can explain it.]*
5. **Statement of Code Understanding and Ownership:**
   - *All architecture, business rules, controllers, models, and service classes have been reviewed, tested, and verified locally by the team. Team member Md Zahid Hasan Nerob (ID: 24341207) has complete technical ownership of the code, understands all request flows, data models, and transactional logic, and is fully prepared to explain, modify, debug, and defend every line of implementation during the individual project viva.*

# **10\. Individual Contribution Summary**

**Student:** Md Zahid Hasan Nerob (ID: 24341207)  
**Assigned / Implemented Features:**
- **Feature 1 (F1): Recipe-Based Inventory Deduction:** Defined dish models and portion ingredient recipes. Built POS sale recording with live recipe verification and atomic inventory deduction across earliest active batches (FIFO). Enforced strict transaction rejection when usable stock is insufficient.
- **Feature 2 (F2): Batch Expiry Monitoring:** Implemented batch tracking with configurable warning windows (3, 7, 14, 30 days), critical shelf-life status badges, and automated exclusion of expired batches from usable kitchen inventory.
- **Feature 3 (F3): Automatic Reorder Drafting:** Implemented low-stock detection comparing usable stock against minimum thresholds. Built auto-draft replenishment engine calculating target reorder quantities with duplicate draft prevention.
- **Feature 4 (F4): Purchase-Order Approval:** Built manager review workflow allowing quantity adjustments, approval, and rejection with mandatory audit logging and decision reasons.
- **Feature 5 (F5): Physical Stock Reconciliation:** Implemented physical inventory counting, live variance indicators (surplus/shortage), and managerial transactional adjustments.
- **Feature 6 (F6): Waste Reporting and Approval:** Built staff waste reporting with financial loss auto-calculation in BDT and manager stock deduction approval.
- **Authentication & Security:** Created dedicated login/logout system with role-based access (Manager vs Staff) and quick 1-click credential switching for evaluation.

# **11\. Pre-Submission Checklist**

| Checklist Item | Confirmed (Yes/No) |
| :---- | :---- |
| The application implements the MVC architecture | Yes |
| At least 20 features are listed and each is correctly counted per the granularity rule | Yes |
| No forbidden framework (e.g. Django, Flask as primary backend) was used | Yes |
| All four sprints' goals and attainment are recorded in Section 7 | No — Sprint 2–4 end-of-week attainment still to be written by the team |
| The GitHub repository is up to date and the section faculty is added as a collaborator | Yes |
| The AI Usage Disclosure (Section 9) is complete and honest | No — team review status in Section 9 item 4 still to be filled in |
| I can personally explain and defend every feature listed in this document during the viva | Yes |

ID    Feature    Manageable implementation  
F1    Recipe-based inventory deduction    Define ingredient quantities for each dish. Recording a sale deducts the required quantities automatically. Reject the transaction if usable stock is insufficient.  
F2    Batch expiry monitoring    Record ingredient batches with expiry dates. Display expired and soon-to-expire batches using a configurable warning window. Exclude expired stock from usable inventory.  
F3    Automatic reorder drafting    When usable stock falls below its threshold, calculate the quantity needed to reach a target level and generate a draft purchase order. Prevent duplicate drafts.  
F4    Purchase-order approval    Managers review, adjust, approve, or reject reorder drafts. Only approved orders become visible to suppliers. Preserve the decision and reason.  
F5    Physical stock reconciliation    Staff submit physical counts. The system calculates differences from recorded stock, and managers approve or reject the proposed adjustments.  
F6    Waste reporting and approval    Staff report damaged or spoiled ingredients against a batch. Approved reports deduct stock and record the reason, quantity, and estimated loss.  
F7    Supplier quotation comparison and award    Managers issue a procurement request. Suppliers submit quotations, and managers compare totals and delivery dates before awarding one quotation.  
F8    Recurring purchase scheduling    Managers configure weekly or monthly supply orders. The system creates a draft when an order becomes due; schedules can be paused or modified.  
F9    Delivery receipt and discrepancy handling    Staff compare delivered quantities with an order, record accepted/damaged/missing quantities, and generate a goods receipt. Only accepted goods increase stock.  
F10    Controlled order-status tracking    Show an order’s timeline and enforce permitted transitions, such as Approved → Accepted → Packing → Dispatched → Delivered → Reconciled.  
F11    Supplier volume-based pricing    Suppliers maintain product offerings and quantity-based price tiers. The system selects the applicable price and preserves the agreed price on an approved order.  
F12    Delivery assignment and proof of delivery    Suppliers assign dispatched orders to delivery personnel. Assigned personnel upload delivery evidence and record delivery time. Restaurant receipt confirmation controls stock updates.  
F13    Recipe cost and margin analysis    Calculate ingredient cost per dish and gross margin using current recorded ingredient costs and selling prices. Identify dishes below a manager-defined margin target.  
F14    Invoice-linked dispute handling    Open a dispute against an invoice, exchange messages, attach evidence, and record its resolution in a dedicated thread.  
zuss88 — 11/6/26, 4:40 PM  
ID    Additional feature    Why it is a separate capability  
F15    Three-way invoice matching    Compare invoice lines against approved purchase-order prices and accepted receipt quantities; flag discrepancies and block settlement eligibility until resolved.  
F16    Supplier account ledger    Record invoice charges, manual payment entries, and approved credits; calculate outstanding balances and prevent duplicate financial postings.  
F17    Supplier return and credit workflow    Request the return of previously accepted goods, obtain approval, record their dispatch, and apply a supplier-confirmed credit without deducting stock twice.  
F18    Ingredient substitution during shortages    Configure approved alternatives and conversion ratios. When an ingredient is insufficient, obtain manager approval to use and deduct an available substitute.  
F19    Supplier performance evaluation    Calculate on-time delivery and accepted-quantity rates from completed orders, with filters by supplier and reporting period.  
F20    Inventory movement traceability    Reconstruct an ingredient batch’s stock history from receipts, sales, waste, returns, and adjustments; show opening balance, movements, closing balance, and source records.  
Each member feature:  
