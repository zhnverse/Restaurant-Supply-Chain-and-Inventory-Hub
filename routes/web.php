<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CostAnalysisController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\DeliveryReceiptController;
use App\Http\Controllers\DisputeController;
use App\Http\Controllers\InvoiceMatchingController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\RecurringOrderController;
use App\Http\Controllers\SupplierPricingController;
use App\Http\Controllers\BatchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DishController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockReconciliationController;
use App\Http\Controllers\StockTraceabilityController;
use App\Http\Controllers\SubstitutionController;
use App\Http\Controllers\SupplierLedgerController;
use App\Http\Controllers\SupplierPerformanceController;
use App\Http\Controllers\SupplierReturnController;
use App\Http\Controllers\WasteReportController;
use Illuminate\Support\Facades\Route;

// ── Authentication ──
Route::get('login', [AuthController::class, 'showLogin'])->name('login');
Route::post('login', [AuthController::class, 'login']);
Route::get('login/quick/{role}', [AuthController::class, 'quickLogin'])->name('login.quick');
Route::post('logout', [AuthController::class, 'logout'])->name('logout');

// ── Application Routes (signed-in users only) ──
Route::middleware('auth')->group(function () {
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // ── F1: Recipe-Based Inventory Deduction ──
    Route::resource('dishes', DishController::class)->only(['index', 'create', 'store']);
    Route::resource('sales', SaleController::class)->only(['index', 'create', 'store']);

    // ── F2: Batch Expiry Monitoring ──
    Route::resource('batches', BatchController::class)->only(['index', 'create', 'store']);

    // ── F3 & F4: Automatic Reorder Drafting & Purchase-Order Approval ──
    Route::post('purchase-orders/auto-draft', [PurchaseOrderController::class, 'autoDraft'])
        ->name('purchase-orders.auto-draft');
    Route::post('purchase-orders/{id}/approve', [PurchaseOrderController::class, 'approve'])
        ->name('purchase-orders.approve')->middleware('manager');
    Route::post('purchase-orders/{id}/reject', [PurchaseOrderController::class, 'reject'])
        ->name('purchase-orders.reject')->middleware('manager');
    Route::resource('purchase-orders', PurchaseOrderController::class)->only(['index', 'create', 'store', 'show']);

    // ── F5: Stock Reconciliation ──
    Route::resource('stock-reconciliations', StockReconciliationController::class)
        ->only(['index', 'create', 'store', 'show']);
    Route::post('stock-reconciliations/{id}/approve', [StockReconciliationController::class, 'approve'])
        ->name('stock-reconciliations.approve')->middleware('manager');
    Route::post('stock-reconciliations/{id}/reject',  [StockReconciliationController::class, 'reject'])
        ->name('stock-reconciliations.reject')->middleware('manager');

    // ── F6: Waste Reports ──
    Route::resource('waste-reports', WasteReportController::class)
        ->only(['index', 'create', 'store', 'show']);
    Route::post('waste-reports/{id}/approve', [WasteReportController::class, 'approve'])
        ->name('waste-reports.approve')->middleware('manager');
    Route::post('waste-reports/{id}/reject',  [WasteReportController::class, 'reject'])
        ->name('waste-reports.reject')->middleware('manager');

    // ── F7: Supplier quotations ──
    Route::get('quotations', [QuotationController::class, 'index'])->name('quotations.index');
    Route::post('quotations', [QuotationController::class, 'storeQuotation'])->name('quotations.store');
    Route::middleware('manager')->group(function () {
        Route::post('procurement-requests', [QuotationController::class, 'storeRequest'])->name('procurement-requests.store');
        Route::post('quotations/{quotation}/award', [QuotationController::class, 'award'])->name('quotations.award');
    });

    // ── F8: Recurring purchase schedules ──
    Route::get('recurring-orders', [RecurringOrderController::class, 'index'])->name('recurring-orders.index');
    Route::middleware('manager')->group(function () {
        Route::post('recurring-orders', [RecurringOrderController::class, 'store'])->name('recurring-orders.store');
        Route::put('recurring-orders/{schedule}', [RecurringOrderController::class, 'update'])->name('recurring-orders.update');
        Route::post('recurring-orders/{schedule}/toggle', [RecurringOrderController::class, 'toggle'])->name('recurring-orders.toggle');
        Route::post('recurring-orders/run-due', [RecurringOrderController::class, 'runDue'])->name('recurring-orders.run');
    });

    // ── F9: Goods receipts ──
    Route::get('delivery-receipts', [DeliveryReceiptController::class, 'index'])->name('delivery-receipts.index');
    Route::post('delivery-receipts/{order}', [DeliveryReceiptController::class, 'store'])->name('delivery-receipts.store');

    // ── F10: Order status tracking ──
    Route::get('order-tracking', [OrderTrackingController::class, 'index'])->name('order-tracking.index');
    Route::post('order-tracking/{order}', [OrderTrackingController::class, 'update'])->name('order-tracking.update');

    // ── F11: Supplier price tiers ──
    Route::get('supplier-pricing', [SupplierPricingController::class, 'index'])->name('supplier-pricing.index');
    Route::post('supplier-pricing', [SupplierPricingController::class, 'store'])->name('supplier-pricing.store');

    // ── F12: Delivery assignment and proof ──
    Route::get('deliveries', [DeliveryController::class, 'index'])->name('deliveries.index');
    Route::post('deliveries', [DeliveryController::class, 'store'])->name('deliveries.store');
    Route::post('deliveries/{assignment}/proof', [DeliveryController::class, 'proof'])->name('deliveries.proof');

    // ── F13: Recipe cost and margins ──
    Route::get('recipe-margins', [CostAnalysisController::class, 'index'])->name('margins.index');
    Route::post('recipe-margins/target', [CostAnalysisController::class, 'updateTarget'])->name('margins.target')->middleware('manager');

    // ── F14: Invoice disputes ──
    Route::get('disputes', [DisputeController::class, 'index'])->name('disputes.index');
    Route::post('disputes', [DisputeController::class, 'store'])->name('disputes.store');
    Route::get('disputes/{dispute}', [DisputeController::class, 'show'])->name('disputes.show');
    Route::post('disputes/{dispute}/messages', [DisputeController::class, 'message'])->name('disputes.messages');
    Route::post('disputes/{dispute}/resolve', [DisputeController::class, 'resolve'])->name('disputes.resolve')->middleware('manager');

    // ── F15: Three-way invoice matching ──
    Route::get('invoice-matching', [InvoiceMatchingController::class, 'index'])->name('invoices.index');
    Route::post('invoice-matching/{order}', [InvoiceMatchingController::class, 'store'])->name('invoices.store');

    // ── F16: Supplier account ledger ──
    Route::get('ledger', [SupplierLedgerController::class, 'index'])->name('ledger.index');
    Route::middleware('manager')->group(function () {
        Route::post('ledger/invoices/{invoice}/post', [SupplierLedgerController::class, 'postInvoice'])->name('ledger.invoices.post');
        Route::post('ledger/payments', [SupplierLedgerController::class, 'storePayment'])->name('ledger.payments.store');
    });

    // ── F17: Supplier returns and credits ──
    Route::get('returns', [SupplierReturnController::class, 'index'])->name('returns.index');
    Route::post('returns', [SupplierReturnController::class, 'store'])->name('returns.store');
    Route::post('returns/{return}/dispatch', [SupplierReturnController::class, 'markDispatched'])->name('returns.dispatch');
    Route::middleware('manager')->group(function () {
        Route::post('returns/{return}/approve', [SupplierReturnController::class, 'approve'])->name('returns.approve');
        Route::post('returns/{return}/reject', [SupplierReturnController::class, 'reject'])->name('returns.reject');
        Route::post('returns/{return}/credit', [SupplierReturnController::class, 'credit'])->name('returns.credit');
    });

    // ── F18: Ingredient substitution ──
    Route::get('substitutions', [SubstitutionController::class, 'index'])->name('substitutions.index');
    Route::post('substitutions/requests', [SubstitutionController::class, 'storeRequest'])->name('substitutions.requests.store');
    Route::middleware('manager')->group(function () {
        Route::post('substitutions/rules', [SubstitutionController::class, 'storeRule'])->name('substitutions.rules.store');
        Route::post('substitutions/rules/{rule}/toggle', [SubstitutionController::class, 'toggleRule'])->name('substitutions.rules.toggle');
        Route::post('substitutions/requests/{substitutionRequest}/approve', [SubstitutionController::class, 'approve'])->name('substitutions.requests.approve');
        Route::post('substitutions/requests/{substitutionRequest}/reject', [SubstitutionController::class, 'reject'])->name('substitutions.requests.reject');
    });

    // ── F19: Supplier performance ──
    Route::get('analytics/suppliers', [SupplierPerformanceController::class, 'index'])->name('analytics.suppliers');

    // ── F20: Stock movement traceability ──
    Route::get('inventory/traceability', [StockTraceabilityController::class, 'index'])->name('inventory.traceability');
});
