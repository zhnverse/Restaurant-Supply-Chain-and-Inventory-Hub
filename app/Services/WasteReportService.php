<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\IngredientBatch;
use App\Models\WasteReport;
use Illuminate\Support\Facades\DB;

class WasteReportService
{
    public function __construct(private StockMovementService $movements) {}

    /**
     * Create a new waste report.
     */
    public function createReport(array $data, int $reportedBy): WasteReport
    {
        $ingredient = Ingredient::findOrFail($data['ingredient_id']);

        // Auto-calculate estimated loss if not provided
        $estimatedLoss = isset($data['estimated_loss']) && $data['estimated_loss'] > 0
            ? $data['estimated_loss']
            : round((float)$data['quantity'] * (float)$ingredient->cost_per_unit, 2);

        return WasteReport::create([
            'restaurant_id'  => 1,
            'ingredient_id'  => $data['ingredient_id'],
            'batch_id'       => $data['batch_id'] ?? null,
            'reported_by'    => $reportedBy,
            'quantity'       => $data['quantity'],
            'reason'         => $data['reason'],
            'description'    => $data['description'] ?? null,
            'estimated_loss' => $estimatedLoss,
            'status'         => 'pending',
        ]);
    }

    /**
     * Approve waste report: deduct quantity from ingredient stock.
     *
     * Stock may have been sold or adjusted between the report and the
     * approval, so the quantity is checked again here. If the batch or the
     * ingredient no longer holds it, the approval is refused and nothing
     * changes, instead of silently deducting less than was reported.
     */
    public function approve(WasteReport $report, int $approverId, ?string $notes = null): void
    {
        DB::transaction(function () use ($report, $approverId, $notes) {
            // Re-read the report inside the transaction so it cannot be approved twice.
            $report = WasteReport::lockForUpdate()->findOrFail($report->id);
            if (!$report->isPending()) {
                throw new \RuntimeException('Only pending waste reports can be approved.');
            }

            $quantity = (float) $report->quantity;
            $ingredient = Ingredient::lockForUpdate()->findOrFail($report->ingredient_id);

            if ((float) $ingredient->current_stock < $quantity) {
                throw new \RuntimeException(
                    "Cannot approve: only {$ingredient->current_stock} {$ingredient->unit} of {$ingredient->name} is left in stock, but {$quantity} was reported."
                );
            }

            if ($report->batch_id) {
                $batch = IngredientBatch::lockForUpdate()->findOrFail($report->batch_id);

                if ((float) $batch->remaining_quantity < $quantity) {
                    throw new \RuntimeException(
                        "Cannot approve: batch {$batch->batch_number} has only {$batch->remaining_quantity} {$ingredient->unit} left, but {$quantity} was reported."
                    );
                }

                $batch->remaining_quantity = round((float) $batch->remaining_quantity - $quantity, 2);
                $batch->save();
            }

            // Deduct waste quantity from current stock and log it (F20)
            $this->movements->apply(
                $ingredient,
                -$quantity,
                'waste',
                $report,
                $report->batch_id,
                $approverId,
                ucfirst($report->reason)
            );

            $report->update([
                'status'        => 'approved',
                'approved_by'   => $approverId,
                'approved_at'   => now(),
                'manager_notes' => $notes,
            ]);
        });
    }

    /**
     * Reject waste report without touching stock.
     */
    public function reject(WasteReport $report, int $approverId, ?string $notes = null): void
    {
        if (!$report->isPending()) {
            throw new \RuntimeException('Only pending waste reports can be rejected.');
        }

        $report->update([
            'status'        => 'rejected',
            'approved_by'   => $approverId,
            'approved_at'   => now(),
            'manager_notes' => $notes,
        ]);
    }

    /**
     * Get summary stats for dashboard.
     */
    public function getStats(): array
    {
        return [
            'total'         => WasteReport::count(),
            'pending'       => WasteReport::where('status', 'pending')->count(),
            'approved'      => WasteReport::where('status', 'approved')->count(),
            'rejected'      => WasteReport::where('status', 'rejected')->count(),
            'total_loss'    => WasteReport::where('status', 'approved')->sum('estimated_loss'),
        ];
    }
}
