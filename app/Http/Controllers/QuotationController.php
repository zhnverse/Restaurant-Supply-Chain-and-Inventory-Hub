<?php

namespace App\Http\Controllers;

use App\Models\ProcurementRequest;
use App\Models\Quotation;
use App\Services\QuotationService;
use Illuminate\Http\Request;
use RuntimeException;

/** F7: Supplier quotation comparison and award. */
class QuotationController extends Controller
{
    public function __construct(private QuotationService $service) {}

    public function index()
    {
        $requests = ProcurementRequest::with('quotations', 'creator')->latest()->get();

        return view('quotations.index', [
            'requests'    => $requests,
            'comparisons' => $requests->mapWithKeys(fn ($r) => [$r->id => $this->service->compare($r)]),
        ]);
    }

    public function storeRequest(Request $request)
    {
        $data = $request->validate([
            'title'             => 'required|string|max:255',
            'details'           => 'nullable|string|max:2000',
            'delivery_deadline' => 'nullable|date|after_or_equal:today',
        ]);
        $this->service->openRequest($data, $request->user()->id);

        return back()->with('success', 'Procurement request opened for quotations.');
    }

    public function storeQuotation(Request $request)
    {
        $data = $request->validate([
            'procurement_request_id' => 'required|exists:procurement_requests,id',
            'supplier'               => 'required|string|max:255',
            'total_amount'           => 'required|numeric|min:0.01',
            'delivery_date'          => 'required|date|after_or_equal:today',
            'notes'                  => 'nullable|string|max:1000',
        ]);

        try {
            $this->service->submitQuotation($data);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['quotation' => $e->getMessage()]);
        }

        return back()->with('success', 'Quotation submitted.');
    }

    public function award(Quotation $quotation)
    {
        try {
            $this->service->award($quotation->id);
        } catch (RuntimeException $e) {
            return back()->withErrors(['quotation' => $e->getMessage()]);
        }

        return back()->with('success', "Quotation from {$quotation->supplier} awarded.");
    }
}
