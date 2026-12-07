<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'po_number',
        'supplier',
        'status',
        'is_auto_draft',
        'total_amount',
        'generated_by',
        'notes',
        'manager_notes',
        'approved_by',
        'approved_at',
        'expected_delivery_date',
        'delivered_at',
    ];

    protected $casts = [
        'is_auto_draft' => 'boolean',
        'total_amount' => 'decimal:2',
        'approved_at' => 'datetime',
        'expected_delivery_date' => 'date',
        'delivered_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    /** F10: allowed next status for each status. */
    public const NEXT_STATUS = [
        'approved'   => 'accepted',
        'accepted'   => 'packing',
        'packing'    => 'dispatched',
        'dispatched' => 'delivered',
        'delivered'  => 'reconciled',
    ];

    public static function nextNumber(): string
    {
        $next = (int) static::max('id') + 1;

        return 'PO-' . now()->format('Ymd') . '-' . str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    public function nextStatus(): ?string
    {
        return self::NEXT_STATUS[$this->status] ?? null;
    }

    public function statusHistory()
    {
        return $this->hasMany(OrderStatusHistory::class)->oldest('id');
    }

    public function deliveryAssignments()
    {
        return $this->hasMany(DeliveryAssignment::class);
    }

    public function invoices()
    {
        return $this->hasMany(SupplierInvoice::class);
    }

    public function goodsReceipts()
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    /** F19: delivered on or before the expected date. Null when no date was set. */
    public function wasDeliveredOnTime(): ?bool
    {
        if (!$this->expected_delivery_date || !$this->delivered_at) {
            return null;
        }

        return $this->delivered_at->toDateString() <= $this->expected_delivery_date->toDateString();
    }

    public function generator()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }
}
