<?php

namespace App\Http\Controllers;

use App\Models\SupplierInvoice;
use App\Models\SupplierLedgerEntry;
use App\Services\SupplierLedgerService;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * F16: Supplier account ledger.
 */
class SupplierLedgerController extends Controller
{
    public function __construct(private SupplierLedgerService $ledger) {}

    public function index(Request $request)
    {
        $supplier = $request->validate(['supplier' => 'nullable|string|max:255'])['supplier'] ?? null;

        $postedInvoiceIds = SupplierLedgerEntry::where('entry_type', 'invoice')
            ->where('source_type', (new SupplierInvoice)->getMorphClass())
            ->pluck('source_id');

        return view('ledger.index', [
            'balances'         => $this->ledger->balances(),
            'supplier'         => $supplier,
            'statement'        => $supplier ? $this->ledger->statement($supplier) : collect(),
            'unpostedInvoices' => SupplierInvoice::whereNotIn('id', $postedInvoiceIds)->latest('invoice_date')->get(),
        ]);
    }

    public function postInvoice(Request $request, SupplierInvoice $invoice)
    {
        try {
            $this->ledger->postInvoice($invoice, $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->withErrors(['ledger' => $e->getMessage()]);
        }

        return back()->with('success', "Invoice {$invoice->invoice_number} charged to {$invoice->supplier}.");
    }

    public function storePayment(Request $request)
    {
        $data = $request->validate([
            'supplier'   => 'required|string|max:255',
            'amount'     => 'required|numeric|min:0.01',
            'reference'  => 'required|string|max:100',
            'entry_date' => 'required|date|before_or_equal:today',
            'notes'      => 'nullable|string|max:255',
        ]);

        try {
            $this->ledger->recordPayment($data['supplier'], (float) $data['amount'], $data['reference'], $data['entry_date'], $request->user()->id, $data['notes'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['ledger' => $e->getMessage()]);
        }

        return redirect()->route('ledger.index', ['supplier' => $data['supplier']])
            ->with('success', "Payment {$data['reference']} recorded.");
    }
}
