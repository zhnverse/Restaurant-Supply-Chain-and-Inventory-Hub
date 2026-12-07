<?php

namespace App\Services;

use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * F19: Supplier performance evaluation.
 *
 * Completed orders are those marked delivered or reconciled. For each
 * supplier, within an optional period (by delivery date):
 *   on-time rate        = orders delivered on/before expected date
 *                         / orders that had an expected date
 *   accepted-qty rate   = accepted quantity / ordered quantity on goods receipts
 */
class SupplierPerformanceService
{
    public function evaluate(?string $supplier = null, ?string $from = null, ?string $to = null): Collection
    {
        $orders = PurchaseOrder::query()
            ->whereIn('status', ['delivered', 'reconciled'])
            ->whereNotNull('delivered_at')
            ->when($supplier, fn ($q) => $q->where('supplier', $supplier))
            ->when($from, fn ($q) => $q->where('delivered_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($to, fn ($q) => $q->where('delivered_at', '<=', Carbon::parse($to)->endOfDay()))
            ->get();

        return $orders->groupBy('supplier')->map(function (Collection $supplierOrders, string $name) {
            $withDate = $supplierOrders->filter(fn ($o) => $o->wasDeliveredOnTime() !== null);
            $onTime = $withDate->filter(fn ($o) => $o->wasDeliveredOnTime())->count();

            $receiptItems = GoodsReceiptItem::whereHas(
                'receipt',
                fn ($q) => $q->whereIn('purchase_order_id', $supplierOrders->pluck('id'))
            )->get();

            $ordered = (float) $receiptItems->sum('ordered_quantity');
            $accepted = (float) $receiptItems->sum('accepted_quantity');

            return [
                'supplier'          => $name,
                'completed_orders'  => $supplierOrders->count(),
                'orders_with_date'  => $withDate->count(),
                'on_time_orders'    => $onTime,
                'on_time_rate'      => $withDate->count() ? round(100 * $onTime / $withDate->count(), 1) : null,
                'ordered_quantity'  => round($ordered, 2),
                'accepted_quantity' => round($accepted, 2),
                'damaged_quantity'  => round((float) $receiptItems->sum('damaged_quantity'), 2),
                'missing_quantity'  => round((float) $receiptItems->sum('missing_quantity'), 2),
                'accepted_rate'     => $ordered > 0 ? round(100 * $accepted / $ordered, 1) : null,
            ];
        })->sortBy('supplier')->values();
    }

    public function suppliers(): Collection
    {
        return PurchaseOrder::query()->distinct()->orderBy('supplier')->pluck('supplier');
    }
}
