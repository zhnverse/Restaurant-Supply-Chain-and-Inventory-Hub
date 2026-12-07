<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Services\OrderStatusService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/** F10: Controlled order-status tracking. */
class OrderTrackingController extends Controller
{
    public function __construct(private OrderStatusService $service) {}

    public function index()
    {
        return view('orders.tracking', [
            'orders' => PurchaseOrder::with('statusHistory.changer')
                ->whereIn('status', array_merge(array_keys(PurchaseOrder::NEXT_STATUS), ['reconciled']))
                ->latest()
                ->get(),
        ]);
    }

    public function update(Request $request, PurchaseOrder $order)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_values(PurchaseOrder::NEXT_STATUS))],
            'notes'  => 'nullable|string|max:255',
        ]);

        try {
            $this->service->transition($order, $data['status'], $request->user()->id, $data['notes'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', "Order {$order->po_number} marked {$data['status']}.");
    }
}
