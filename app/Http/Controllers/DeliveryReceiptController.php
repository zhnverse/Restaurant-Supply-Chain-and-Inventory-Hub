<?php

namespace App\Http\Controllers;

use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Services\GoodsReceiptService;
use Illuminate\Http\Request;
use RuntimeException;

/** F9: Delivery receipt and discrepancy handling. */
class DeliveryReceiptController extends Controller
{
    public function __construct(private GoodsReceiptService $service) {}

    public function index()
    {
        return view('delivery-receipts.index', [
            'orders'   => PurchaseOrder::with('items.ingredient')->where('status', 'delivered')->latest()->get(),
            'receipts' => GoodsReceipt::with('purchaseOrder', 'items.purchaseOrderItem.ingredient')->latest()->limit(20)->get(),
        ]);
    }

    public function store(Request $request, PurchaseOrder $order)
    {
        $data = $request->validate([
            'notes'                     => 'nullable|string|max:1000',
            'lines'                     => 'required|array|min:1',
            'lines.*.accepted_quantity' => 'required|numeric|min:0',
            'lines.*.damaged_quantity'  => 'nullable|numeric|min:0',
            'lines.*.missing_quantity'  => 'nullable|numeric|min:0',
            'lines.*.expiry_date'       => 'nullable|date|after:today',
        ]);

        try {
            $receipt = $this->service->receive($order, $data['lines'], $request->user()->id, $data['notes'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['receipt' => $e->getMessage()]);
        }

        return back()->with('success', "Goods receipt {$receipt->receipt_number} saved. Only accepted quantities were added to stock.");
    }
}
