<?php

namespace App\Http\Controllers;

use App\Models\InvoiceDispute;
use App\Models\SupplierInvoice;
use App\Services\DisputeService;
use Illuminate\Http\Request;
use RuntimeException;

/** F14: Invoice-linked dispute handling. */
class DisputeController extends Controller
{
    public function __construct(private DisputeService $service) {}

    public function index()
    {
        return view('disputes.index', [
            'disputes' => InvoiceDispute::with('invoice', 'opener')->latest()->get(),
            'invoices' => SupplierInvoice::latest('invoice_date')->get(),
        ]);
    }

    public function show(InvoiceDispute $dispute)
    {
        return view('disputes.show', ['dispute' => $dispute->load('invoice', 'messages.user', 'opener', 'resolver')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_invoice_id' => 'required|exists:supplier_invoices,id',
            'subject'             => 'required|string|max:255',
            'description'         => 'required|string|max:2000',
        ]);

        try {
            $dispute = $this->service->open(SupplierInvoice::findOrFail($data['supplier_invoice_id']), $data['subject'], $data['description'], $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['dispute' => $e->getMessage()]);
        }

        return redirect()->route('disputes.show', $dispute)->with('success', "Dispute #{$dispute->id} opened.");
    }

    public function message(Request $request, InvoiceDispute $dispute)
    {
        $data = $request->validate([
            'message'    => 'required|string|max:2000',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        try {
            $this->service->addMessage($dispute, $request->user(), $data['message'], $request->file('attachment'));
        } catch (RuntimeException $e) {
            return back()->withErrors(['dispute' => $e->getMessage()]);
        }

        return back()->with('success', 'Message added.');
    }

    public function resolve(Request $request, InvoiceDispute $dispute)
    {
        $data = $request->validate([
            'resolution'     => 'required|string|max:2000',
            'accept_invoice' => 'nullable|boolean',
        ]);

        try {
            $this->service->resolve($dispute, $data['resolution'], $request->user()->id, $request->boolean('accept_invoice'));
        } catch (RuntimeException $e) {
            return back()->withErrors(['dispute' => $e->getMessage()]);
        }

        return back()->with('success', 'Dispute resolved.');
    }
}
