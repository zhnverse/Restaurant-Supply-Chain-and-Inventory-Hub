<?php

namespace App\Http\Controllers;

use App\Models\DeliveryAssignment;
use App\Models\PurchaseOrder;
use App\Services\DeliveryService;
use Illuminate\Http\Request;
use RuntimeException;

/** F12: Delivery assignment and proof of delivery. */
class DeliveryController extends Controller
{
    public function __construct(private DeliveryService $service) {}

    public function index()
    {
        return view('deliveries.index', [
            'orders'      => PurchaseOrder::where('status', 'dispatched')
                ->whereDoesntHave('deliveryAssignments', fn ($q) => $q->where('status', 'assigned'))
                ->latest()->get(),
            'assignments' => DeliveryAssignment::with('purchaseOrder', 'proofs')->latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'purchase_order_id' => 'required|exists:purchase_orders,id',
            'delivery_person'   => 'required|string|max:255',
            'phone'             => 'nullable|string|max:40',
        ]);

        try {
            $this->service->assign(PurchaseOrder::findOrFail($data['purchase_order_id']), $data['delivery_person'], $data['phone'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['delivery' => $e->getMessage()]);
        }

        return back()->with('success', 'Delivery assigned.');
    }

    public function proof(Request $request, DeliveryAssignment $assignment)
    {
        $data = $request->validate([
            'proof' => 'required|image|max:5120',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $this->service->recordProof($assignment, $request->file('proof'), $data['notes'] ?? null, $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->withErrors(['delivery' => $e->getMessage()]);
        }

        return back()->with('success', 'Proof of delivery recorded. The restaurant can now record the goods receipt.');
    }
}
