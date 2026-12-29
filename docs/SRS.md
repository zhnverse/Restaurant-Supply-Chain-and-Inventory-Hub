**CSE470: Software Engineering**

**Software Requirements Specification (SRS)**

*End-of-Semester Submission Template*

# Restaurant Supply Chain and Inventory Hub 

Prepared By

| Student ID | Name |
| :---: | :---: |
| 23301563 | Kumar Shagata Biswas |
| 19301025 | Shuddho Sadik |
| 24341207 | Md Zahid Hasan Nerob |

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

| Layer | Technology used | Purpose |
| :---- | :---- | :---- |
| Frontend | Blade, HTML, CSS, Bootstrap 5.3, vanilla JavaScript | Forms, dashboards, tables, and responsive interaction |
| Backend | PHP 8.4 and Laravel 11 | MVC application, validation, authorisation, workflows |
| Database | SQLite (development and tests); MySQL supported | Relational records and transactional updates |
| Scheduled processing | Laravel scheduler (`orders:generate-recurring`, daily at 00:05) | Recurring purchase-order drafts (F8) |
| Testing | Laravel testing facilities with PHPUnit | Business-rule, authorisation, and integration tests |
| Version control | Git and GitHub | Collaborative development and sprint evidence |
| Deployment | Local assessment server; optional PHP-compatible hosting | Demonstration and access |

Laravel was chosen because it provides a visible MVC structure while supporting the relational and transactional workflows required by this project.

**Significant third-party packages and services**

| Package / service | Version | Purpose | Licence |
| :---- | :---- | :---- | :---- |
| `laravel/framework` | 11.x | MVC framework: routing, Eloquent ORM, validation, authentication, scheduler | MIT |
| `laravel/tinker` | 2.x | Interactive console (development only) | MIT |
| `phpunit/phpunit` | 11.x | Automated tests (development only) | BSD-3-Clause |
| `fakerphp/faker`, `mockery/mockery`, `nunomaduro/collision` | 1.x / 1.x / 8.x | Test data, test doubles, readable test errors (development only) | MIT / BSD-3-Clause / MIT |
| `laravel/pint`, `laravel/pail`, `laravel/sail` | 1.x | Code style, log viewing, optional Docker environment (development only, Laravel defaults) | MIT |
| Bootstrap (jsDelivr CDN) | 5.3.2 | Layout, forms, tables, modals | MIT |
| Font Awesome Free (cdnjs CDN) | 6.5.0 | Icons | Icons CC BY 4.0, code MIT |
| Inter font (Google Fonts) | — | Interface font | SIL OFL 1.1 |

No package or service implements an assessed feature; all 20 features are written in the project's own models, services, controllers and views.

## **3.3 Class Diagram**

Main model classes and relationships (attributes trimmed to the important ones). A full class diagram is also in `docs/classdiagram/CSE470_Group11_Class_Diagram.pdf`.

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

| Req. ID | Requirement | Feature Description | Actor | MVC Components Touched | Sprint Completed | Status |
| :---- | :---- | :---- | :---- | :---- | :---- | :---- |
| R1 (F1) | Recipe-based inventory deduction | Define ingredient quantities for each dish. Recording a sale deducts the required quantities automatically. Reject transaction if usable stock is insufficient. | Inventory Staff / Cashier | Model: Dish, RecipeIngredient, Sale, SaleDeduction; View: dishes/{index,create}, sales/{index,create}; Controller: DishController, SaleController, SaleService | Sprint 1 | Done |
| R2 (F2) | Batch expiry monitoring | Record ingredient batches with expiry dates. Display expired and soon-to-expire batches using a configurable warning window. Exclude expired stock from usable inventory. | Inventory Staff / Manager | Model: IngredientBatch, Ingredient; View: batches/{index,create}; Controller: BatchController, BatchExpiryService | Sprint 1 | Done |
| R3 (F3) | Automatic reorder drafting | When usable stock falls below its threshold, calculate quantity needed to reach target level and generate draft purchase order. Prevent duplicate drafts. | Scheduled System Process / Manager | Model: PurchaseOrder, PurchaseOrderItem, Ingredient; View: purchase-orders/{index,create,show}; Controller: PurchaseOrderController, ReorderService | Sprint 1 | Done |
| R4 (F4) | Purchase-order approval | Managers review, adjust, approve, or reject reorder drafts. Only approved orders become visible to suppliers. Preserve decision and reason. | Restaurant Manager | Model: PurchaseOrder, PurchaseOrderItem; View: purchase-orders/show; Controller: PurchaseOrderController, PurchaseOrderService | Sprint 1 | Done |
| R5 (F5) | Physical stock reconciliation | Staff submit physical stock counts. System calculates differences from recorded stock, and managers review, approve, or reject proposed adjustments. Approved adjustments update actual stock. | Inventory Staff (Submit), Restaurant Manager (Approve/Reject) | Model: StockReconciliation, StockReconciliationItem, Ingredient; View: stock-reconciliations/{index,create,show}; Controller: StockReconciliationController, StockReconciliationService | Sprint 1 | Done |
| R6 (F6) | Waste reporting and approval | Staff report damaged or spoiled ingredients against a batch. Approved reports deduct stock and record reason, quantity, and estimated financial loss. | Inventory Staff (Report), Restaurant Manager (Approve/Reject) | Model: WasteReport, Ingredient, IngredientBatch; View: waste-reports/{index,create,show}; Controller: WasteReportController, WasteReportService | Sprint 1 | Done |
| R7 (F7) | Supplier quotation comparison and award | Managers issue procurement request. Suppliers submit quotations, and managers compare totals and delivery dates before awarding one quotation. | Restaurant Manager / Supplier | Model: ProcurementRequest, Quotation; View: quotations/index; Controller: QuotationController, QuotationService | Sprint 2 | Done |
| R8 (F8) | Recurring purchase scheduling | Managers configure weekly or monthly supply orders. System creates a draft when an order becomes due; schedules can be paused or modified. | Restaurant Manager | Model: RecurringOrderSchedule, PurchaseOrder; View: recurring-orders/index; Controller: RecurringOrderController, RecurringOrderService, orders:generate-recurring command | Sprint 2 | Done |
| R9 (F9) | Delivery receipt and discrepancy handling | Staff compare delivered quantities with order, record accepted/damaged/missing quantities, and generate goods receipt. Only accepted goods increase stock. | Inventory Staff | Model: GoodsReceipt, GoodsReceiptItem, IngredientBatch; View: delivery-receipts/index; Controller: DeliveryReceiptController, GoodsReceiptService | Sprint 2 | Done |
| R10 (F10) | Controlled order-status tracking | Show order timeline and enforce permitted transitions: Approved → Accepted → Packing → Dispatched → Delivered → Reconciled. | Restaurant Manager / Supplier / Delivery Staff | Model: OrderStatusHistory, PurchaseOrder; View: orders/tracking; Controller: OrderTrackingController, OrderStatusService | Sprint 2 | Done |
| R11 (F11) | Supplier volume-based pricing | Suppliers maintain product offerings and quantity-based price tiers. System selects applicable price and preserves agreed price on approved order. | Supplier / System | Model: SupplierProduct, SupplierPriceTier; View: supplier/pricing; Controller: SupplierPricingController, SupplierPricingService | Sprint 2 | Done |
| R12 (F12) | Delivery assignment and proof of delivery | Suppliers assign dispatched orders to delivery personnel. Assigned personnel upload delivery evidence and record delivery time. | Delivery Personnel / Supplier | Model: DeliveryAssignment, DeliveryProof; View: deliveries/index; Controller: DeliveryController, DeliveryService | Sprint 3 | Done |
| R13 (F13) | Recipe cost and margin analysis | Calculate ingredient cost per dish and gross margin using current recorded ingredient costs and selling prices. Flag dishes below margin target. | Restaurant Manager | Model: Dish, RecipeIngredient, Setting; View: analysis/margins; Controller: CostAnalysisController, RecipeCostService | Sprint 3 | Done |
| R14 (F14) | Invoice-linked dispute handling | Open a dispute against an invoice, exchange messages, attach evidence, and record resolution in dedicated thread. | Restaurant Manager / Supplier | Model: InvoiceDispute, DisputeMessage, SupplierInvoice; View: disputes/{index,show}; Controller: DisputeController, DisputeService | Sprint 3 | Done |
| R15 (F15) | Three-way invoice matching | Compare invoice lines against approved purchase-order prices and accepted receipt quantities; flag discrepancies and block settlement eligibility. | Restaurant Manager | Model: SupplierInvoice, SupplierInvoiceItem, GoodsReceiptItem; View: invoices/match; Controller: InvoiceMatchingController, InvoiceMatchingService | Sprint 3 | Done |
| R16 (F16) | Supplier account ledger | Record invoice charges, manual payment entries, and approved credits; calculate outstanding balances and prevent duplicate financial postings. | Restaurant Manager | Model: SupplierLedgerEntry, SupplierInvoice; View: ledger/index; Controller: SupplierLedgerController, SupplierLedgerService | Sprint 3 | Done |
| R17 (F17) | Supplier return and credit workflow | Request return of previously accepted goods, obtain approval, record dispatch, and apply supplier-confirmed credit without double deducting stock. | Inventory Staff / Manager / Supplier | Model: SupplierReturn, GoodsReceiptItem; View: returns/index; Controller: SupplierReturnController, SupplierReturnService | Sprint 4 | Done |
| R18 (F18) | Ingredient substitution during shortages | Configure approved alternatives and conversion ratios. When ingredient is insufficient, obtain manager approval to use and deduct available substitute. | Inventory Staff / Manager | Model: IngredientSubstitution, SubstitutionRequest, SubstitutionRequestItem; View: substitutions/index; Controller: SubstitutionController, SubstitutionService | Sprint 4 | Done |
| R19 (F19) | Supplier performance evaluation | Calculate on-time delivery and accepted-quantity rates from completed orders, with filters by supplier and reporting period. | Restaurant Manager | Model: PurchaseOrder, GoodsReceiptItem; View: analytics/suppliers; Controller: SupplierPerformanceController, SupplierPerformanceService | Sprint 4 | Done |
| R20 (F20) | Inventory movement traceability | Reconstruct ingredient batch stock history from receipts, sales, waste, returns, and adjustments; show opening balance, movements, closing balance, and sources. | Inventory Staff / Manager | Model: StockMovement; View: inventory/traceability; Controller: StockTraceabilityController, StockMovementService | Sprint 4 | Done |

## **4.1 Feature Count Summary**

| Minimum features required (per Project Outline, Section 7\) | 20 |
| :---- | :---- |
| Total features listed in Section 4 above | 20 |
| Total features fully completed (“Done” per Section 7.2 of the Project Outline) | 20 (F1–F20) |

# **5\. External Interface Requirements (Optional)**

| Interface Type | Description |
| :---- | :---- |
| User Interface | Web-based responsive UI built with Bootstrap 5 and Blade templates; compatible with desktop, tablet, and mobile browsers. |
| Hardware Interface | Standard client devices (laptops, POS terminals, smartphones) with display resolution 1024x768 or higher. |
| Software Interface (APIs, third-party services) | Local or hosted PHP 8.4+ environment, SQLite / MySQL relational database server. |
| Communication Interface | Standard HTTP / HTTPS protocols for secure web client-server communication. |

# **6\. Non-Functional Requirements (Optional)**

| Category | Requirement |
| :---- | :---- |
| Performance | Sub-second page rendering; stock deductions and batch FIFO queries execute in milliseconds within database transactions. |
| Security | Role-based route authorization (Manager vs Staff), CSRF protection on all forms, hashed passwords, Eloquent parameterized SQL queries. |
| Usability | Clean enterprise UI, color-coded badges for expiry warnings and approval states, responsive navigation, and 1-click evaluation logins. |
| Reliability / Availability | Transactional consistency (DB::transaction) guarantees zero orphaned records or half-applied stock changes during system disruptions. |
| Scalability | Normalized relational database schema with indexed foreign keys, designed to scale across extensive ingredient catalogs and batch histories. |

# **7\. Sprint History and Review Ceremony Log**

| Sprint | Goals Set (Start of Week) | Attainment Reported (End of Week) | Features Completed This Sprint |
| :---- | :---- | :---- | :---- |
| Sprint 1 | 1. Setup Laravel 11 MVC foundation, migrations, SQLite/MySQL configuration.<br>2. Build complete Authentication & Role-based Access system (Manager vs Staff).<br>3. Implement core inventory features: Recipe-based deduction (F1), Batch expiry tracking (F2), Auto reorder drafts (F3), Purchase order approval (F4), Physical reconciliation (F5), and Waste reporting (F6).<br>4. Establish transactional integrity and clean Bootstrap 5 UI. | 1. Foundation and database schema successfully established.<br>2. Authentication system operational with test accounts and route guards.<br>3. All 6 target core features (F1 to F6) fully implemented with database transactions, business logic services, and interactive views.<br>4. 100% test cases passed; atomic commits pushed to GitHub repository. | F1, F2, F3, F4, F5, F6 |
| Sprint 2 | 1. Implement Delivery receipt & discrepancy handling (F9).<br>2. Build Controlled order-status tracking timeline (F10).<br>3. Implement Ingredient substitution during kitchen shortages (F18).<br>4. Implement Inventory movement traceability log (F20). | 1. Features 7–11 successfully implemented, covering Supplier Quotation Comparison and Award, Recurring Purchase Scheduling, Delivery Receipt and Discrepancy Handling, Controlled Order-Status Tracking, and Supplier Volume-Based Pricing.<br>2. Database migration and supporting backend logic established for the new features.<br>3. Interactive views, controllers, and application routes integrated with the existing system.<br>4. Sprint 2 code committed and successfully pushed to the team's GitHub repository in a separate feature branch. | F7, F8, F9, F10, F11 |
| Sprint 3 | 1. Build Supplier quotation comparison and award (F7).<br>2. Build Recurring purchase order scheduling (F8).<br>3. Implement Supplier volume-based tiered pricing (F11).<br>4. Implement Delivery assignment and proof of delivery (F12). | 1. F12–F15 completed (delivery assignment and proof of delivery, recipe cost and margin analysis, invoice-linked disputes, three-way invoice matching). First version committed by Kumar Shagata Biswas on 3 Dec (commit af45bee, merged in PR #1); reworked on 7 Dec into separate models, services, controllers and views.<br>2. F16 (supplier ledger) completed, merged in PR #2 on 7 Dec. The code for F17–F20 (supplier returns and credits, ingredient substitution, supplier performance, stock movement traceability) was merged in the same PR; the team counts F17–F20 as Sprint 4 features (see the Sprint 4 row). This code was generated with Claude Code and is disclosed in Section 9.<br>3. Fixed defects found during the sprint: F10 status changes blocked on SQLite, server error when submitting or approving F5/F6, pages reachable without login, expired batches used in F1 sales.<br>4. Added 46 automated PHPUnit tests; all pass.<br>5. SRS updated with architecture and class diagrams, test table and screenshots for F7–F20. | F12, F13, F14, F15, F16 |
| Sprint 4 | 1. Recipe cost and gross margin analysis (F13).<br>2. Invoice dispute management thread (F14).<br>3. Three-way invoice matching against POs and receipts (F15).<br>4. Supplier ledger and financial balance tracking (F16).<br>5. Supplier return and credit workflow (F17).<br>6. Supplier performance metrics (F19). | *Recorded from the Git history on 29 Dec 2026; the team should confirm it at the Sprint 4 review.*<br>1. Features counted for Sprint 4 by the team: F17 (supplier returns and credits), F18 (ingredient substitution), F19 (supplier performance) and F20 (stock movement traceability). Their code was first merged on 7 Dec in PR #2 (see Section 9). The other Sprint 4 goals (F13–F16) were completed in Sprint 3. The rest of the sprint was used for testing, defect fixes and documentation:<br>2. F1: Kumar Shagata Biswas added a test that a sale deducts each recipe ingredient from stock and from its batch (commit 1f3003c, 28 Dec).<br>3. F2: Kumar Shagata Biswas fixed a batch expiring today being shown as expired, with a test (b173d8b, 28 Dec). Kumar Shagata Biswas committed the move of the F2 filters into `BatchExpiryService`, which fixed batches expiring on the last day of a window being left out of the list and limited the window to 3, 7, 14 or 30 days, with 6 tests (1d4f175, 29 Dec; code written with Claude Code, see Section 9). Md Zahid Hasan Nerob opened PR #4 so the dashboard uses the same service and used-up batches no longer raise expiry alerts, with 4 tests (1a99861; code written with Claude Code).<br>4. F20: Kumar Shagata Biswas added a test for opening and closing balances over a date range (cf45d2d, 29 Dec).<br>5. F6 and F15: Shuddho Sadik uploaded two fixes in one commit (fbc0e5b, 29 Dec; code written with Claude Code). F6: a waste report is checked against current stock and batch again at approval and cannot be approved twice (5 tests). F15: goods already billed on a payable invoice cannot be matched again on a second invoice (4 tests). The F15 fix had been prepared as Kumar Shagata Biswas's task; Kumar Shagata Biswas later committed the same F15 change from his own account (aac9bfa, merged in c374e84, 29 Dec).<br>6. Kumar Shagata Biswas added the class diagram PDF `docs/classdiagram/CSE470_Group11_Class_Diagram.pdf` (72f6e1a, 29 Dec).<br>7. 67 automated tests; all pass. | F17, F18, F19, F20 |

## **7.1 Deviations and Lessons Learned**

- **Sprint 1 Attainment:** Completed all 6 core inventory and procurement features ahead of schedule. Initially planned F5 & F6, but expanded to include F1–F4 and full role authentication to establish a cohesive, testable end-to-end inventory cycle for initial evaluation.
- **Correction (7 Dec 2026):** The Sprint 1 attainment above says route guards were in place and all test cases passed. A later review found that application routes had no `auth` middleware, there were no automated tests, and submitting or approving a stock count (F5) or a waste report (F6) failed with a server error because `StockReconciliationController` and `WasteReportController` used `Auth` without importing it. These were fixed on 7 Dec 2026 and are now covered by automated tests (see Section 8).
- **Sprint 4 (28–29 Dec 2026):** The Sprint 4 plan was finished early, so the sprint went to testing. Two date bugs in F2 were found: `isExpired()` counted a batch expiring today as expired, and the list filters compared stored values such as `2026-12-31 00:00:00` with `2026-12-31`, which left out the last day of each window. Lesson: compare dates with `whereDate()` and test the boundary days (today, the last day of a window, the day after).
- **Sprint 4, approvals and billing:** Two more defects of the same kind were found: something checked when a record is submitted can change before a manager approves it. An F6 waste report was approved even after the stock had been sold, silently deducting less than reported. An F15 invoice was matched against the full accepted quantity, so a second invoice for the same goods could be paid twice. Lesson: check again inside the approval transaction, and count what has already been used or billed.
- **Sprint 4, commit practice:** Commit fbc0e5b ("Add files via upload") put two members' tasks into one commit made through the GitHub web upload, without a pull request, and commit messages for AI-written code did not always say so. Lesson: each member commits only their own work, with a message that says what changed, through a pull request; AI use is recorded in Section 9.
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
| F17 - Supplier Returns | Return 6 of 10 approved; 7 of that batch is then used in sales before dispatch; then request 4 more. | Dispatch refused, return stays approved, stock and batch unchanged at 3; new request for 4 refused (only 3 left in the batch). | Passed (automated: SupplierReturnAndLedgerTest) |
| F17 - Supplier Returns | Received batch has expired; return all 5 and dispatch. | Return allowed; stock goes to 0 (expired goods can still be sent back). | Passed (automated: SupplierReturnAndLedgerTest) |
| F18 - Ingredient Substitution | 2 × dish needing 10 butter with 4 butter; rule 1 butter = 0.8 ghee; manager approves. | No stock change before approval; after: butter 0, ghee 20 − 4.8 = 15.2, sale linked. | Passed (automated: SubstitutionTest) |
| F18 - Ingredient Substitution | Reject request; substitute also short; stock ran out before approval; ingredient as its own substitute. | No sale and no stock change; request refused; approval refused and stays pending; validation error. | Passed (automated: SubstitutionTest) |
| F19 - Supplier Performance | Supplier A: one on-time order (100/100 accepted), one late (80/100). Supplier B: no expected date. | A: 50% on time, 90% accepted. B: on-time "no expected dates", 100% accepted. Supplier and date filters applied. | Passed (automated: SupplierPerformanceTest) |
| F20 - Movement Traceability | Receipt 100, sell 30, approve 5 waste. | Movements receipt/sale/waste; in +100, out −35; closing = current stock 65. | Passed (automated: StockTraceabilityTest) |
| F20 - Movement Traceability | History from yesterday when stock arrived 10 days ago. | Opening 50, one movement, closing 40. | Passed (automated: StockTraceabilityTest) |
| F1/F2 - Expired batches | Sell when an expired batch exists. | Expired batch untouched; only usable stock consumed. (Fix: FIFO used to consume expired batches first.) | Passed (automated: StockTraceabilityTest) |
| F1 - Recipe-Based Inventory Deduction | Burger uses 2 beef and 1 bun; stock 20 beef and 10 buns; sell 3. | Sale total ৳750; beef 20 → 14 and buns 10 → 7 in stock and in the batch; deductions of 6 and 3 recorded. | Passed (automated: InventoryCoreTest) |
| F2 - Batch Expiry Monitoring | Batch expires today. | Not expired; 0 days remaining; shown under Critical, not under Expired. | Passed (automated: InventoryCoreTest) |
| F2 - Batch Expiry Monitoring | `?window=` set to 3, 7, 14, 30, then 0, −5, 5, 365, `abc`. | Allowed values used; every other value falls back to 7 days. | Passed (automated: BatchExpiryTest) |
| F2 - Batch Expiry Monitoring | Batches expiring −2, 0, 3, 6 and 20 days from today, and one with no expiry date; open each tab. | Expired: −2 only. Critical: 0 and 3. Warning (7 days): 0, 3 and 6; 20 appears with a 30-day window. Fresh: 20 and no expiry. (Regression: the 3-day batch used to be missing from Critical.) | Passed (automated: BatchExpiryTest) |
| F2 - Batch Expiry Monitoring | Same batches; compare the count cards with the tabs. | Counts 1 expired, 2 critical, 3 warning, each equal to its tab. | Passed (automated: BatchExpiryTest) |
| F2 - Batch Expiry Monitoring | Open the Warning tab with `window=999`. | Page uses 7 days; the 6-day batch shown, the 20-day batch not. | Passed (automated: BatchExpiryTest) |
| F2 - Batch Expiry Monitoring | Register a 30-unit batch, then let it expire. | One stock movement logged; recorded 30, usable 0, expired 30 shown. | Passed (automated: BatchExpiryTest) |
| F2 - Batch Expiry Monitoring | 16 expired batches; open Expired with a 14-day window. | Page links keep `status=expired` and `window=14`. | Passed (automated: BatchExpiryTest) |
| F20 - Movement Traceability | Oil: 50 received 10 days ago, +20 five days ago, −5 two days ago; history from 3 days ago to yesterday. | Opening 70; one movement of −5; running and closing balance 65; total out −5. | Passed (automated: StockTraceabilityTest) |
| F6 - Waste Approval | Report 4 of 10 milk from a batch; 8 are sold before approval; manager approves. | Approval refused with the reason; report stays pending; stock and batch stay at 2; no waste movement. | Passed (automated: WasteApprovalTest) |
| F6 - Waste Approval | Report 3 oil held outside batches; stock drops to 1 before approval. | Approval refused; report pending; stock 1. | Passed (automated: WasteApprovalTest) |
| F6 - Waste Approval | Approve a 4-unit report; then approve it again. | Movement −4 on the batch; stock and batch 10 → 6; second approval refused; one waste movement. | Passed (automated: WasteApprovalTest) |
| F6 - Waste Approval | Manager approves with a note. | Approving manager and note saved. | Passed (automated: WasteApprovalTest) |
| F15 - Three-Way Matching | 10 accepted; invoice INV-A for 10, then INV-B for the same 10. | INV-A matched; INV-B discrepancy (10 already billed, 0 billable); only INV-A can be posted to the ledger; page shows "10 already billed". | Passed (automated: InvoiceDoubleBillingTest) |
| F15 - Three-Way Matching | Two orders of the same ingredient and supplier, each billed once. | Both matched. | Passed (automated: InvoiceDoubleBillingTest) |
| F15 - Three-Way Matching | Invoice for 10 when 8 accepted is accepted after a dispute; then a new invoice for 8. | New invoice is a discrepancy (already billed). | Passed (automated: InvoiceDoubleBillingTest) |
| F15 - Three-Way Matching | Wrong-price invoice, then a corrected one for the same goods. | Wrong one discrepancy; corrected one matched. | Passed (automated: InvoiceDoubleBillingTest) |
| F2 - Dashboard Alerts | Batches expired, expiring today, on day 7 and day 20. | Dashboard counts equal the batch page (1 expired, 2 expiring); banner lists the today and day-7 batches. | Passed (automated: DashboardExpiryTest) |
| F2 - Dashboard Alerts | Used-up batches (0 left) that are expired or expiring, plus one with stock. | Only the batch with stock is alerted; used-up batches still appear under all batches; banner names its 7-day window. | Passed (automated: DashboardExpiryTest) |
| Security | Guest opens `/`; staff approves a PO or creates a substitution rule; quick login outside local. | Redirect to login; HTTP 403 and no change; HTTP 404. | Passed (automated: AuthorizationTest) |

**Known limitations (29 Dec 2026):** suppliers and delivery personnel are not separate user accounts, so supplier-side actions are entered by restaurant users. The system serves one restaurant. A stock-count surplus (F5) is added as stock not held in a batch. An invoice in discrepancy that a manager accepts through a dispute (F14) is not checked against goods already billed on another invoice, so in that case the same goods could still become payable twice.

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
   - **Also changed by AI (third pass, 7 Dec 2026):** F17 dispatch now takes returned goods only from the batch they were received into, refuses the dispatch if that batch no longer holds the quantity (instead of silently clamping it), and allows returning expired goods; two tests added.
   - **Also written by AI (Sprint 4, 28–29 Dec 2026), and the commits that contain it:**
     - `1d4f175` (committed by Kumar Shagata Biswas): F2 `BatchExpiryService`, `BatchController` changes, the window dropdown, and `tests/Feature/BatchExpiryTest.php`.
     - `fbc0e5b` (uploaded by Shuddho Sadik): F6 re-check at approval in `WasteReportService` and `tests/Feature/WasteApprovalTest.php`; F15 already-billed check in `InvoiceMatchingService`, the invoice page note, and `tests/Feature/InvoiceDoubleBillingTest.php`.
     - `aac9bfa` (committed by Kumar Shagata Biswas, merged in `c374e84`): the same F15 change as in `fbc0e5b`, plus the note file `KUMAR_F15_README.md`.
     - `1a99861`, PR #4 (committed by Md Zahid Hasan Nerob): dashboard expiry alerts through `BatchExpiryService`, used-up batches ignored, and `tests/Feature/DashboardExpiryTest.php`.
     - The Sprint 4 SRS updates (Sections 3.2, 7, 8, 9 and 10 text) were drafted with Claude Code from the Git history.
     - Not written by Claude Code: commits `1f3003c`, `b173d8b`, `cf45d2d` and `72f6e1a` by Kumar Shagata Biswas.
   - **Team review status:** *[To be completed by the team: who reviewed each part, what was changed, and confirmation that every member can explain it.]*
5. **Statement of Code Understanding and Ownership:**
   - *All architecture, business rules, controllers, models, and service classes have been reviewed, tested, and verified locally by the team. Team member Md Zahid Hasan Nerob (ID: 24341207) has complete technical ownership of the code, understands all request flows, data models, and transactional logic, and is fully prepared to explain, modify, debug, and defend every line of implementation during the individual project viva.*

# **10\. Individual Contribution Summary**

**Student:** Md Zahid Hasan Nerob (ID: 24341207)  
**Assigned features (team contribution tracker, 33% contribution):** F5 Physical stock reconciliation, F6 Waste reporting and approval, F15 Three-way invoice matching, F16 Supplier account ledger, F17 Supplier return and credit workflow, F18 Ingredient substitution during shortages, F20 Inventory movement traceability.

**Sprint 1 work (as recorded earlier by the team):**
- **Feature 1 (F1): Recipe-Based Inventory Deduction:** Defined dish models and portion ingredient recipes. Built POS sale recording with live recipe verification and atomic inventory deduction across earliest active batches (FIFO). Enforced strict transaction rejection when usable stock is insufficient.
- **Feature 2 (F2): Batch Expiry Monitoring:** Implemented batch tracking with configurable warning windows (3, 7, 14, 30 days), critical shelf-life status badges, and automated exclusion of expired batches from usable kitchen inventory.
- **Feature 3 (F3): Automatic Reorder Drafting:** Implemented low-stock detection comparing usable stock against minimum thresholds. Built auto-draft replenishment engine calculating target reorder quantities with duplicate draft prevention.
- **Feature 4 (F4): Purchase-Order Approval:** Built manager review workflow allowing quantity adjustments, approval, and rejection with mandatory audit logging and decision reasons.
- **Feature 5 (F5): Physical Stock Reconciliation:** Implemented physical inventory counting, live variance indicators (surplus/shortage), and managerial transactional adjustments.
- **Feature 6 (F6): Waste Reporting and Approval:** Built staff waste reporting with financial loss auto-calculation in BDT and manager stock deduction approval.
- **Sprint 4 (from Git):** PR #4, commit 1a99861: F2 dashboard expiry alerts use `BatchExpiryService` and ignore used-up batches, with 4 tests (code written with Claude Code, see Section 9).
- **Authentication & Security:** Created dedicated login/logout system with role-based access (Manager vs Staff) and quick 1-click credential switching for evaluation.

**Student:** Kumar Shagata Biswas (ID: 23301563)  
**Commits in the repository (from Git, GitHub account Ocean-source):**
- af45bee (3 Dec 2026): first version of F7–F15, merged in PR #1.
- 1f3003c (28 Dec 2026): test that a sale deducts recipe quantities from stock and batches (F1).
- b173d8b (28 Dec 2026): fix for a batch expiring today being shown as expired, with a test (F2).
- 1d4f175 (29 Dec 2026): F2 expiry filters moved into `BatchExpiryService`, with 6 tests (code written with Claude Code, see Section 9).
- cf45d2d (29 Dec 2026): test for opening and closing balances over a date range (F20).
- 72f6e1a (29 Dec 2026): class diagram PDF in `docs/classdiagram/`.
- aac9bfa (29 Dec 2026), merged in c374e84: F15 already-billed check with 4 tests, the same change already uploaded in fbc0e5b (code written with Claude Code, see Section 9).

**Assigned features (team contribution tracker, 33% contribution):** F1 Recipe-based inventory deduction, F2 Batch expiry monitoring, F7 Supplier quotation comparison and award, F10 Controlled order-status tracking, F11 Supplier volume-based pricing, F12 Delivery assignment and proof of delivery, F13 Recipe cost and margin analysis.

**What was done on each feature:** *[To be written by Kumar Shagata Biswas.]*

**Student:** Shuddho Sadik (ID: 19301025)  
**Commits in the repository (from Git, GitHub account ShuddhoSadik00):**
- fbc0e5b (29 Dec 2026), "Add files via upload": F6 waste approval re-check (5 tests) and F15 already-billed check (4 tests); code written with Claude Code, see Section 9. The F15 part had been prepared as Kumar Shagata Biswas's task.

**Assigned features (team contribution tracker, 33% contribution):** F3 Automatic reorder drafting, F4 Purchase-order approval, F8 Recurring purchase scheduling, F9 Delivery receipt and discrepancy handling, F14 Invoice-linked dispute handling, F19 Supplier performance evaluation.

**What was done on each feature:** *[To be written by Shuddho Sadik.]*

# **11\. Pre-Submission Checklist**

| Checklist Item | Confirmed (Yes/No) |
| :---- | :---- |
| The application implements the MVC architecture | Yes |
| At least 20 features are listed and each is correctly counted per the granularity rule | Yes |
| No forbidden framework (e.g. Django, Flask as primary backend) was used | Yes |
| All four sprints' goals and attainment are recorded in Section 7 | Yes — Sprint 4 attainment recorded from the Git history; the team to confirm it at the Sprint 4 review |
| The GitHub repository is up to date and the section faculty is added as a collaborator | Yes |
| The AI Usage Disclosure (Section 9) is complete and honest | No — team review status in Section 9 item 4 still to be filled in |
| I can personally explain and defend every feature listed in this document during the viva | Yes |
