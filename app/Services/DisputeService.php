<?php

namespace App\Services;

use App\Models\InvoiceDispute;
use App\Models\SupplierInvoice;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * F14: Invoice-linked dispute handling.
 * A dispute is opened against a recorded invoice and keeps a message thread
 * with evidence files. While it is open the invoice cannot be posted to the
 * supplier ledger (F16). A manager records the resolution, which closes it.
 */
class DisputeService
{
    public function open(SupplierInvoice $invoice, string $subject, string $description, int $userId): InvoiceDispute
    {
        if ($invoice->hasOpenDispute()) {
            throw new RuntimeException("Invoice {$invoice->invoice_number} already has an open dispute.");
        }

        return InvoiceDispute::create([
            'supplier_invoice_id' => $invoice->id,
            'purchase_order_id'   => $invoice->purchase_order_id,
            'invoice_number'      => $invoice->invoice_number,
            'supplier'            => $invoice->supplier,
            'subject'             => $subject,
            'description'         => $description,
            'status'              => 'open',
            'opened_by'           => $userId,
        ]);
    }

    public function addMessage(InvoiceDispute $dispute, User $author, string $message, ?UploadedFile $evidence): void
    {
        if (!$dispute->isOpen()) {
            throw new RuntimeException('This dispute is resolved; no more messages can be added.');
        }

        $dispute->messages()->create([
            'user_id'         => $author->id,
            'sender'          => $author->name,
            'message'         => $message,
            'attachment_path' => $evidence?->store('dispute-evidence', 'public'),
        ]);
    }

    /**
     * $acceptInvoice = true means the manager accepts the invoice as billed
     * after the dispute; a discrepancy invoice then becomes payable (F15).
     */
    public function resolve(InvoiceDispute $dispute, string $resolution, int $managerId, bool $acceptInvoice = false): InvoiceDispute
    {
        if (!$dispute->isOpen()) {
            throw new RuntimeException('This dispute is already resolved.');
        }

        if ($acceptInvoice && $dispute->invoice && $dispute->invoice->match_status === 'discrepancy') {
            $dispute->invoice->update(['match_status' => 'accepted_after_dispute']);
        }

        $dispute->update([
            'status'      => 'resolved',
            'resolution'  => $resolution,
            'resolved_by' => $managerId,
            'resolved_at' => now(),
        ]);

        return $dispute;
    }
}
