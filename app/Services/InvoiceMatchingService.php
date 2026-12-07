<?php

namespace App\Services;

use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\SupplierInvoice;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * F15: Three-way invoice matching.
 * Each invoice line is compared with the approved PO price and with the
 * quantity accepted on goods receipts. Any difference marks the invoice as a
 * discrepancy, which blocks settlement (F16) until it is resolved.
 */
class InvoiceMatchingService
{
    public const QTY_TOLERANCE = 0.001;
    public const PRICE_TOLERANCE = 0.01;

    /** @param array<int, array{invoiced_quantity: float, invoiced_unit_price: float}> $lines keyed by purchase_order_item_id */
    public function match(PurchaseOrder $order, string $invoiceNumber, string $invoiceDate, array $lines): SupplierInvoice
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
            $qty = (float) $line['invoiced_quantity'];
            $price = (float) $line['invoiced_unit_price'];
            $qtyOk = abs($qty - $accepted) < self::QTY_TOLERANCE;
            $priceOk = abs($price - (float) $item->unit_cost) < self::PRICE_TOLERANCE;
            $matched = $matched && $qtyOk && $priceOk;
            $total += $qty * $price;

            $results[] = [
                'purchase_order_item_id' => $item->id,
                'ingredient'     => $item->ingredient?->name,
                'ordered'        => (float) $item->quantity,
                'accepted'       => $accepted,
                'invoiced'       => $qty,
                'po_price'       => (float) $item->unit_cost,
                'invoice_price'  => $price,
                'quantity_match' => $qtyOk,
                'price_match'    => $priceOk,
            ];
        }

        if (!$results) {
            throw new RuntimeException('An invoice needs at least one line.');
        }

        return DB::transaction(function () use ($order, $invoiceNumber, $invoiceDate, $lines, $results, $total, $matched) {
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
        });
    }
}
