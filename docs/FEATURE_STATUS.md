# Feature List with Completion Status

Checked on 29 December 2026. "Tests" names the PHPUnit class in `tests/Feature/` that exercises the feature.
All 67 tests pass (`php artisan test`).

| ID | Feature | Status | Controller → Service | Tests |
|---|---|---|---|---|
| F1 | Recipe-based inventory deduction | Done | SaleController, DishController → SaleService | InventoryCoreTest, StockTraceabilityTest |
| F2 | Batch expiry monitoring | Done (window edge dates and used-up batches fixed 29 Dec) | BatchController, DashboardController → BatchExpiryService | InventoryCoreTest, BatchExpiryTest, DashboardExpiryTest |
| F3 | Automatic reorder drafting | Done | PurchaseOrderController → ReorderService | InventoryCoreTest |
| F4 | Purchase-order approval | Done | PurchaseOrderController → PurchaseOrderService | InventoryCoreTest, AuthorizationTest |
| F5 | Physical stock reconciliation | Done (server error on submit fixed 7 Dec) | StockReconciliationController → StockReconciliationService | InventoryCoreTest |
| F6 | Waste reporting and approval | Done (server error fixed 7 Dec; stock re-checked at approval 29 Dec) | WasteReportController → WasteReportService | InventoryCoreTest, WasteApprovalTest, StockTraceabilityTest |
| F7 | Supplier quotation comparison and award | Done | QuotationController → QuotationService | ProcurementTest |
| F8 | Recurring purchase scheduling | Done | RecurringOrderController, `orders:generate-recurring` → RecurringOrderService | ProcurementTest |
| F9 | Delivery receipt and discrepancy handling | Done | DeliveryReceiptController → GoodsReceiptService | OrderTrackingTest |
| F10 | Controlled order-status tracking | Done | OrderTrackingController → OrderStatusService | OrderTrackingTest |
| F11 | Supplier volume-based pricing | Done | SupplierPricingController → SupplierPricingService | ProcurementTest |
| F12 | Delivery assignment and proof of delivery | Done | DeliveryController → DeliveryService | DeliveryAndInvoiceTest |
| F13 | Recipe cost and margin analysis | Done | CostAnalysisController → RecipeCostService | DeliveryAndInvoiceTest |
| F14 | Invoice-linked dispute handling | Done | DisputeController → DisputeService | DeliveryAndInvoiceTest |
| F15 | Three-way invoice matching | Done (already-billed goods not matched twice, 29 Dec) | InvoiceMatchingController → InvoiceMatchingService | DeliveryAndInvoiceTest, InvoiceDoubleBillingTest |
| F16 | Supplier account ledger | Done | SupplierLedgerController → SupplierLedgerService | SupplierReturnAndLedgerTest |
| F17 | Supplier return and credit workflow | Done | SupplierReturnController → SupplierReturnService | SupplierReturnAndLedgerTest |
| F18 | Ingredient substitution during shortages | Done | SubstitutionController → SubstitutionService | SubstitutionTest |
| F19 | Supplier performance evaluation | Done | SupplierPerformanceController → SupplierPerformanceService | SupplierPerformanceTest |
| F20 | Inventory movement traceability | Done | StockTraceabilityController → StockMovementService | StockTraceabilityTest |

## Known limitations

See the README. The main one: suppliers and delivery staff are not user accounts, so their actions are entered by restaurant users.
