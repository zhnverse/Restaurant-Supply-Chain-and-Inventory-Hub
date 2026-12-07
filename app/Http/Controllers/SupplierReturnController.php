<?php

namespace App\Http\Controllers;

use App\Models\GoodsReceiptItem;
use App\Models\SupplierReturn;
use App\Services\SupplierReturnService;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * F17: Supplier return and credit workflow.
 */
class SupplierReturnController extends Controller
{
    public function __construct(private SupplierReturnService $service) {}

    public function index()
    {
        $receiptItems = GoodsReceiptItem::with('receipt.purchaseOrder', 'purchaseOrderItem.ingredient')
            ->where('accepted_quantity', '>', 0)
            ->latest()
            ->get()
            ->filter(fn ($item) => $item->returnableQuantity() > 0);

        return view('returns.index', [
            'returns'      => SupplierReturn::with('ingredient', 'purchaseOrder', 'requester', 'approver')->latest()->get(),
            'receiptItems' => $receiptItems,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'goods_receipt_item_id' => 'required|exists:goods_receipt_items,id',
            'quantity'              => 'required|numeric|min:0.01',
            'reason'                => 'required|string|max:255',
        ]);

        return $this->run(
            fn () => $this->service->request((int) $data['goods_receipt_item_id'], (float) $data['quantity'], $data['reason'], $request->user()->id),
            'Return requested. A manager must approve it before dispatch.'
        );
    }

    public function approve(Request $request, SupplierReturn $return)
    {
        $notes = $request->validate(['manager_notes' => 'nullable|string|max:255'])['manager_notes'] ?? null;

        return $this->run(fn () => $this->service->approve($return, $request->user()->id, $notes), "Return #{$return->id} approved.");
    }

    public function reject(Request $request, SupplierReturn $return)
    {
        $notes = $request->validate(['manager_notes' => 'required|string|max:255'])['manager_notes'];

        return $this->run(fn () => $this->service->reject($return, $request->user()->id, $notes), "Return #{$return->id} rejected.");
    }

    public function markDispatched(Request $request, SupplierReturn $return)
    {
        return $this->run(fn () => $this->service->dispatch($return, $request->user()->id), "Return #{$return->id} dispatched. Stock deducted.");
    }

    public function credit(Request $request, SupplierReturn $return)
    {
        $data = $request->validate([
            'credit_amount'    => 'required|numeric|min:0.01',
            'credit_reference' => 'required|string|max:100',
        ]);

        return $this->run(
            fn () => $this->service->confirmCredit($return, (float) $data['credit_amount'], $data['credit_reference'], $request->user()->id),
            "Credit for return #{$return->id} posted to the supplier ledger."
        );
    }

    private function run(callable $action, string $message)
    {
        try {
            $action();
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['return' => $e->getMessage()]);
        }

        return back()->with('success', $message);
    }
}
