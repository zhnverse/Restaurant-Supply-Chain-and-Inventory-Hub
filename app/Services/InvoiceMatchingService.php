<?php

namespace App\Services;

use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceItem;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * F15: Three-way invoice matching.
 * Each invoice line is compared with the approved PO price and with the
 * quantity accepted on goods receipts. Any difference marks the invoice as a
 * discrepancy, which blocks settlement (F16) until it is resolved.
 *
 * Goods already billed on an earlier payable invoice (matched, or accepted
 * after a dispute) are taken off the accepted quantity first, so the same
 * delivery cannot be matched, and paid, twice.
 */
class InvoiceMatchingService
{
    public const QTY_TOLERANCE = 0.001;
    public const PRICE_TOLERANCE = 0.01;

    /** Invoice statuses that mean the goods on it are billed and will be paid. */
    public const BILLED_STATUSES = ['matched', 'accepted_after_dispute'];

    /** @param array<int, array{invoiced_quantity: float, invoiced_unit_price: float}> $lines keyed by purchase_order_item_id */
    public function match(PurchaseOrder $order, string $invoiceNumber, string $invoiceDate, array $lines): SupplierInvoice
    {
        // One transaction for the check and the save, with the order locked, so two
        // invoices for the same goods entered at the same time cannot both match.
        return DB::transaction(function () use ($order, $invoiceNumber, $invoiceDate, $lines) {
            PurchaseOrder::lockForUpdate()->findOrFail($order->id);

            return $this->matchLocked($order, $invoiceNumber, $invoiceDate, $lines);
        });
    }

    private function matchLocked(PurchaseOrder $order, string $invoiceNumber, string $invoiceDate, array $lines): SupplierInvoice
    {
        $order->loadMissing('items.ingredient');
        $results = [];
        $total = 0.0;
        $matched = true;

        foreach ($lines as $itemId => $line) {
            $item = $order->items->firstWhere('id', (int) $itemId);
            if (!$item) {
                throw new RuntimeException('Invoice lines must belong to the selected purchase order.');
            }

            $accepted = (float) GoodsReceiptItem::where('purchase_order_item_id', $item->id)->sum('accepted_quantity');
            $alreadyInvoiced = $this->alreadyInvoiced($item->id);
            $billable = max(0, round($accepted - $alreadyInvoiced, 2));
            $qty = (float) $line['invoiced_quantity'];
            $price = (float) $line['invoiced_unit_price'];
            $qtyOk = abs($qty - $billable) < self::QTY_TOLERANCE;
            $priceOk = abs($price - (float) $item->unit_cost) < self::PRICE_TOLERANCE;
            $matched = $matched && $qtyOk && $priceOk;
            $total += $qty * $price;

            $results[] = [
                'purchase_order_item_id' => $item->id,
                'ingredient'             => $item->ingredient?->name,
                'ordered'                => (float) $item->quantity,
                'accepted'               => $accepted,
                'already_invoiced'       => $alreadyInvoiced,
                'billable'               => $billable,
                'invoiced'               => $qty,
                'po_price'               => (float) $item->unit_cost,
                'invoice_price'          => $price,
                'quantity_match'         => $qtyOk,
                'price_match'            => $priceOk,
            ];
        }

        if (!$results) {
            throw new RuntimeException('An invoice needs at least one line.');
        }

        $invoice = SupplierInvoice::create([
            'purchase_order_id' => $order->id,
            'invoice_number'    => $invoiceNumber,
            'supplier'          => $order->supplier,
            'invoice_date'      => $invoiceDate,
            'total_amount'      => round($total, 2),
            'match_status'      => $matched ? 'matched' : 'discrepancy',
            'match_results'     => $results,
        ]);

        foreach ($lines as $itemId => $line) {
            $invoice->items()->create([
                'purchase_order_item_id' => $itemId,
                'invoiced_quantity'      => $line['invoiced_quantity'],
                'invoiced_unit_price'    => $line['invoiced_unit_price'],
            ]);
        }

        return $invoice;
    }

    /** Quantity of one PO line already billed on payable invoices. */
    private function alreadyInvoiced(int $purchaseOrderItemId): float
    {
        return (float) SupplierInvoiceItem::where('purchase_order_item_id', $purchaseOrderItemId)
            ->whereHas('invoice', fn ($q) => $q->whereIn('match_status', self::BILLED_STATUSES))
            ->sum('invoiced_quantity');
    }
}
