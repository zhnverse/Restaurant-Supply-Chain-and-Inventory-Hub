<?php

namespace App\Services;

use App\Models\SupplierInvoice;
use App\Models\SupplierLedgerEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * F16: Supplier account ledger.
 *
 * Invoice charges (+), manual payments (-) and approved return credits (-)
 * are posted with a unique posting key, so the same document can never be
 * posted twice. Outstanding balance = sum of a supplier's entries.
 */
class SupplierLedgerService
{
    /** F15 link: only invoices that passed three-way matching can be charged. */
    public function postInvoice(SupplierInvoice $invoice, int $userId): SupplierLedgerEntry
    {
        if (!$invoice->isSettlementEligible()) {
            throw new RuntimeException($invoice->hasOpenDispute()
                ? "Invoice {$invoice->invoice_number} has an open dispute and cannot be posted."
                : "Invoice {$invoice->invoice_number} has unresolved matching discrepancies and cannot be posted.");
        }

        return $this->post([
            'supplier'    => $invoice->supplier,
            'entry_type'  => 'invoice',
            'amount'      => (float) $invoice->total_amount,
            'reference'   => $invoice->invoice_number,
            'posting_key' => "invoice:{$invoice->id}",
            'entry_date'  => $invoice->invoice_date ?? now(),
            'notes'       => 'Invoice charge',
            'recorded_by' => $userId,
        ], $invoice);
    }

    public function recordPayment(string $supplier, float $amount, string $reference, string $date, int $userId, ?string $notes = null): SupplierLedgerEntry
    {
        if ($amount <= 0) {
            throw new RuntimeException('Payment amount must be greater than zero.');
        }

        $outstanding = $this->outstanding($supplier);
        if ($amount > $outstanding + 0.001) {
            throw new RuntimeException(sprintf(
                'Payment of %.2f is more than the outstanding balance of %.2f for %s.',
                $amount,
                $outstanding,
                $supplier
            ));
        }

        return $this->post([
            'supplier'    => $supplier,
            'entry_type'  => 'payment',
            'amount'      => -$amount,
            'reference'   => $reference,
            'posting_key' => 'payment:' . mb_strtolower($supplier) . ':' . mb_strtolower(trim($reference)),
            'entry_date'  => $date,
            'notes'       => $notes,
            'recorded_by' => $userId,
        ]);
    }

    /** Called by F17 when a supplier confirms a return credit. */
    public function postCredit(string $supplier, float $amount, string $reference, string $postingKey, Model $source, int $userId): SupplierLedgerEntry
    {
        return $this->post([
            'supplier'    => $supplier,
            'entry_type'  => 'credit',
            'amount'      => -abs($amount),
            'reference'   => $reference,
            'posting_key' => $postingKey,
            'entry_date'  => now(),
            'notes'       => 'Supplier-confirmed return credit',
            'recorded_by' => $userId,
        ], $source);
    }

    public function outstanding(string $supplier): float
    {
        return round((float) SupplierLedgerEntry::where('supplier', $supplier)->sum('amount'), 2);
    }

    /** One row per supplier with charges, payments, credits and balance. */
    public function balances(): Collection
    {
        return SupplierLedgerEntry::query()
            ->selectRaw("supplier,
                SUM(CASE WHEN entry_type = 'invoice' THEN amount ELSE 0 END) AS charges,
                SUM(CASE WHEN entry_type = 'payment' THEN -amount ELSE 0 END) AS payments,
                SUM(CASE WHEN entry_type = 'credit' THEN -amount ELSE 0 END) AS credits,
                SUM(amount) AS balance")
            ->groupBy('supplier')
            ->orderBy('supplier')
            ->get();
    }

    /** Entries of one supplier with a running balance, oldest first. */
    public function statement(string $supplier): Collection
    {
        $running = 0.0;

        return SupplierLedgerEntry::with('recorder')
            ->where('supplier', $supplier)
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get()
            ->each(function ($entry) use (&$running) {
                $running = round($running + (float) $entry->amount, 2);
                $entry->running_balance = $running;
            });
    }

    private function post(array $attributes, ?Model $source = null): SupplierLedgerEntry
    {
        if (SupplierLedgerEntry::where('posting_key', $attributes['posting_key'])->exists()) {
            throw new RuntimeException("{$attributes['reference']} has already been posted to the ledger.");
        }

        if ($source) {
            $attributes['source_type'] = $source->getMorphClass();
            $attributes['source_id'] = $source->getKey();
        }

        try {
            return SupplierLedgerEntry::create($attributes);
        } catch (UniqueConstraintViolationException) {
            // two requests raced past the check above; the unique index stops the second
            throw new RuntimeException("{$attributes['reference']} has already been posted to the ledger.");
        }
    }
}
