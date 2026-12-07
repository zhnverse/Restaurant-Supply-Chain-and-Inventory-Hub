<?php

namespace App\Services;

use App\Models\ProcurementRequest;
use App\Models\Quotation;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * F7: Supplier quotation comparison and award.
 * A manager opens a request, suppliers quote, the manager compares totals
 * and delivery dates and awards exactly one quotation.
 */
class QuotationService
{
    public function openRequest(array $data, int $userId): ProcurementRequest
    {
        return ProcurementRequest::create($data + ['status' => 'open', 'created_by' => $userId]);
    }

    public function submitQuotation(array $data): Quotation
    {
        $request = ProcurementRequest::findOrFail($data['procurement_request_id']);
        if (!$request->isOpen()) {
            throw new RuntimeException('This procurement request is closed for quotations.');
        }

        return $request->quotations()->create($data + ['status' => 'submitted']);
    }

    /**
     * Quotations of a request with comparison flags:
     * cheapest = lowest total, fastest = earliest delivery date.
     */
    public function compare(ProcurementRequest $request): array
    {
        $quotes = $request->quotations->sortBy('total_amount')->values();
        $lowest = $quotes->min('total_amount');
        $earliest = $quotes->whereNotNull('delivery_date')->min('delivery_date');

        return $quotes->map(fn (Quotation $q) => [
            'quote'    => $q,
            'cheapest' => (float) $q->total_amount === (float) $lowest,
            'fastest'  => $earliest && $q->delivery_date && $q->delivery_date->equalTo($earliest),
        ])->all();
    }

    public function award(int $quotationId): Quotation
    {
        return DB::transaction(function () use ($quotationId) {
            $quote = Quotation::lockForUpdate()->findOrFail($quotationId);
            if ($quote->status !== 'submitted' || !$quote->procurementRequest->isOpen()) {
                throw new RuntimeException('This quotation can no longer be awarded.');
            }

            Quotation::where('procurement_request_id', $quote->procurement_request_id)
                ->where('id', '!=', $quote->id)
                ->update(['status' => 'not_awarded']);
            $quote->update(['status' => 'awarded', 'awarded_at' => now()]);
            $quote->procurementRequest->update(['status' => 'awarded']);

            return $quote;
        });
    }
}
