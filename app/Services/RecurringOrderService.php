<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\PurchaseOrder;
use App\Models\RecurringOrderSchedule;
use Illuminate\Support\Facades\DB;

/**
 * F8: Recurring purchase scheduling.
 * When a schedule is due, one draft purchase order is created and the
 * schedule moves to its next date, so running twice never duplicates a draft.
 * Used by the web page and by the daily `orders:generate-recurring` command.
 */
class RecurringOrderService
{
    public function save(array $data, int $userId, ?RecurringOrderSchedule $schedule = null): RecurringOrderSchedule
    {
        $attributes = [
            'supplier'    => $data['supplier'],
            'frequency'   => $data['frequency'],
            'next_run_at' => $data['next_run_at'],
            'items'       => $this->cleanItems($data['items']),
        ];

        if ($schedule) {
            $schedule->update($attributes);

            return $schedule;
        }

        return RecurringOrderSchedule::create($attributes + ['is_active' => true, 'created_by' => $userId]);
    }

    public function toggle(RecurringOrderSchedule $schedule): RecurringOrderSchedule
    {
        $schedule->update(['is_active' => !$schedule->is_active]);

        return $schedule;
    }

    /** @return PurchaseOrder[] the drafts that were created */
    public function generateDue(?int $userId = null): array
    {
        return DB::transaction(function () use ($userId) {
            $created = [];
            $due = RecurringOrderSchedule::where('is_active', true)
                ->whereDate('next_run_at', '<=', today())
                ->lockForUpdate()
                ->get();

            foreach ($due as $schedule) {
                $po = PurchaseOrder::create([
                    'po_number'     => PurchaseOrder::nextNumber(),
                    'supplier'      => $schedule->supplier,
                    'status'        => 'draft',
                    'is_auto_draft' => false,
                    'total_amount'  => 0,
                    'generated_by'  => $userId ?? $schedule->created_by,
                    'notes'         => "Generated from recurring schedule #{$schedule->id}",
                ]);

                $total = 0;
                foreach ($schedule->items as $line) {
                    $ingredient = Ingredient::find($line['ingredient_id']);
                    if (!$ingredient) {
                        continue;
                    }
                    $qty = (float) $line['quantity'];
                    $cost = (float) $ingredient->cost_per_unit;
                    $total += $qty * $cost;
                    $po->items()->create([
                        'ingredient_id'     => $ingredient->id,
                        'current_stock'     => $ingredient->current_stock,
                        'reorder_threshold' => $ingredient->reorder_threshold,
                        'target_stock'      => $ingredient->target_stock,
                        'quantity'          => $qty,
                        'unit_cost'         => $cost,
                        'total_cost'        => round($qty * $cost, 2),
                    ]);
                }
                $po->update(['total_amount' => round($total, 2)]);

                // catch up past dates so a long-paused schedule creates one draft, not many
                $next = $schedule->followingRunDate();
                while ($next->lte(today())) {
                    $next = $schedule->frequency === 'weekly' ? $next->addWeek() : $next->addMonthNoOverflow();
                }
                $schedule->update(['next_run_at' => $next->toDateString()]);

                $created[] = $po;
            }

            return $created;
        });
    }

    /** Drop empty rows and merge repeated ingredients. */
    private function cleanItems(array $items): array
    {
        $merged = [];
        foreach ($items as $item) {
            if (empty($item['ingredient_id']) || empty($item['quantity']) || (float) $item['quantity'] <= 0) {
                continue;
            }
            $id = (int) $item['ingredient_id'];
            $merged[$id] = ($merged[$id] ?? 0) + (float) $item['quantity'];
        }

        return array_map(fn ($id, $qty) => ['ingredient_id' => $id, 'quantity' => $qty], array_keys($merged), $merged);
    }
}
