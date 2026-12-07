<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\SupplierInvoice;
use App\Services\InvoiceMatchingService;
use Illuminate\Http\Request;
use RuntimeException;

/** F15: Three-way invoice matching. */
class InvoiceMatchingController extends Controller
{
    public function __construct(private InvoiceMatchingService $service) {}

    public function index(Request $request)
    {
        $orders = PurchaseOrder::whereIn('status', ['delivered', 'reconciled'])->latest()->get();
        $selected = $request->filled('order') ? PurchaseOrder::with('items.ingredient')->find($request->integer('order')) : null;

        return view('invoices.match', [
            'orders'   => $orders,
            'selected' => $selected,
            'invoices' => SupplierInvoice::with('purchaseOrder')->latest()->get(),
        ]);
    }

    public function store(Request $request, PurchaseOrder $order)
    {
        $data = $request->validate([
            'invoice_number'              => 'required|string|max:100|unique:supplier_invoices,invoice_number',
            'invoice_date'                => 'required|date|before_or_equal:today',
            'lines'                       => 'required|array|min:1',
            'lines.*.invoiced_quantity'   => 'required|numeric|min:0',
            'lines.*.invoiced_unit_price' => 'required|numeric|min:0',
        ]);

        try {
            $invoice = $this->service->match($order, $data['invoice_number'], $data['invoice_date'], $data['lines']);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['invoice' => $e->getMessage()]);
        }

        return redirect()->route('invoices.index')->with(
            $invoice->match_status === 'matched' ? 'success' : 'warning',
            $invoice->match_status === 'matched'
                ? "Invoice {$invoice->invoice_number} matches PO prices and accepted quantities."
                : "Invoice {$invoice->invoice_number} has discrepancies: settlement is blocked until a dispute resolves it."
        );
    }
}
