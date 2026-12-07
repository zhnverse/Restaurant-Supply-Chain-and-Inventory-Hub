<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\IngredientBatch;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * F20: Inventory movement traceability.
 *
 * apply() is the one place that changes an ingredient's current_stock. It
 * writes a StockMovement row with the change, the resulting balance and the
 * record that caused it. history() rebuilds opening balance, movements and
 * closing balance for an ingredient or a single batch.
 */
class StockMovementService
{
    /**
     * Change an ingredient's stock and log the movement.
     * Stock never goes below zero; the logged quantity is the change that was
     * actually applied, so the movement rows always add up to current_stock.
     */
    public function apply(
        Ingredient $ingredient,
        float $quantity,
        string $type,
        ?Model $source = null,
        ?int $batchId = null,
        ?int $userId = null,
        ?string $notes = null
    ): StockMovement {
        $before = (float) $ingredient->current_stock;
        $after = round(max(0, $before + $quantity), 2);

        $ingredient->current_stock = $after;
        $ingredient->save();

        return StockMovement::create([
            'ingredient_id' => $ingredient->id,
            'batch_id'      => $batchId,
            'type'          => $type,
            'quantity'      => round($after - $before, 2),
            'balance_after' => $after,
            'source_type'   => $source ? $source->getMorphClass() : null,
            'source_id'     => $source?->getKey(),
            'user_id'       => $userId,
            'notes'         => $notes,
        ]);
    }

    /**
     * Take $quantity out of an ingredient, consuming its unexpired batches
     * first-expiry-first-out. One movement is logged per batch touched, plus
     * one without a batch for any quantity not held in a batch.
     *
     * @return StockMovement[]
     */
    public function deductFifo(
        Ingredient $ingredient,
        float $quantity,
        string $type,
        ?Model $source = null,
        ?int $userId = null,
        ?string $notes = null
    ): array {
        $movements = [];
        $remaining = round($quantity, 2);

        $batches = $ingredient->batches()
            ->where('remaining_quantity', '>', 0)
            ->where(function ($q) {
                // expired batches are not usable stock (F2), so never consume them
                $q->whereNull('expiry_date')
                    ->orWhere('expiry_date', '>=', now()->toDateString());
            })
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END, expiry_date ASC')
            ->get();

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }
            $take = min((float) $batch->remaining_quantity, $remaining);
            $batch->remaining_quantity = round((float) $batch->remaining_quantity - $take, 2);
            $batch->save();

            $movements[] = $this->apply($ingredient, -$take, $type, $source, $batch->id, $userId, $notes);
            $remaining = round($remaining - $take, 2);
        }

        if ($remaining > 0) {
            $movements[] = $this->apply($ingredient, -$remaining, $type, $source, null, $userId, $notes);
        }

        return $movements;
    }

    /**
     * Rebuild the stock history of an ingredient, or of one batch when
     * $batchId is given, for the period [$from, $to].
     *
     * @return array{opening: float, movements: Collection, closing: float, total_in: float, total_out: float}
     */
    public function history(int $ingredientId, ?int $batchId = null, ?string $from = null, ?string $to = null): array
    {
        $base = StockMovement::query()
            ->where('ingredient_id', $ingredientId)
            ->when($batchId, fn ($q) => $q->where('batch_id', $batchId));

        $fromAt = $from ? Carbon::parse($from)->startOfDay() : null;
        $toAt = $to ? Carbon::parse($to)->endOfDay() : null;

        $opening = $fromAt
            ? (float) (clone $base)->where('created_at', '<', $fromAt)->sum('quantity')
            : 0.0;

        $movements = (clone $base)
            ->with(['batch', 'user', 'source'])
            ->when($fromAt, fn ($q) => $q->where('created_at', '>=', $fromAt))
            ->when($toAt, fn ($q) => $q->where('created_at', '<=', $toAt))
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        // running balance for the selected scope (ingredient or batch)
        $running = $opening;
        foreach ($movements as $movement) {
            $running = round($running + (float) $movement->quantity, 2);
            $movement->running_balance = $running;
        }

        return [
            'opening'   => round($opening, 2),
            'movements' => $movements,
            'closing'   => round($running, 2),
            'total_in'  => round((float) $movements->where('quantity', '>', 0)->sum('quantity'), 2),
            'total_out' => round((float) $movements->where('quantity', '<', 0)->sum('quantity'), 2),
        ];
    }

    /** Batches of an ingredient that appear in its movement log, for the filter list. */
    public function batchesFor(int $ingredientId): Collection
    {
        return IngredientBatch::where('ingredient_id', $ingredientId)->orderBy('batch_number')->get();
    }
}
