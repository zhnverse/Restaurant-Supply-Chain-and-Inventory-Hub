<?php

namespace App\Console\Commands;

use App\Models\Ingredient;
use App\Models\PurchaseOrder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateRecurringOrders extends Command
{
    protected $signature = 'orders:generate-recurring';
    protected $description = 'Generate draft purchase orders for due recurring schedules';

    public function handle(): int
    {
        $created = 0;
        DB::transaction(function () use (&$created) {
            $schedules = DB::table('recurring_order_schedules')->where('is_active', true)
                ->whereDate('next_run_at', '<=', today())->lockForUpdate()->get();
            foreach ($schedules as $schedule) {
                $lines = json_decode($schedule->items, true) ?: [];
                if (!$lines) continue;
                $po = PurchaseOrder::create([
                    'po_number' => 'PO-' . now()->format('Ymd') . '-' . str_pad(PurchaseOrder::count() + 1, 4, '0', STR_PAD_LEFT),
                    'supplier' => $schedule->supplier, 'status' => 'draft', 'is_auto_draft' => false,
                    'total_amount' => 0, 'generated_by' => $schedule->created_by,
                    'notes' => 'Automatically generated from recurring schedule #' . $schedule->id,
                ]);
                $total = 0;
                foreach ($lines as $line) {
                    $ingredient = Ingredient::find($line['ingredient_id'] ?? 0);
                    if (!$ingredient) continue;
                    $quantity = (float) $line['quantity'];
                    $unitCost = (float) $ingredient->cost_per_unit;
                    $total += $quantity * $unitCost;
                    $po->items()->create([
                        'ingredient_id' => $ingredient->id, 'current_stock' => $ingredient->current_stock,
                        'reorder_threshold' => $ingredient->reorder_threshold, 'target_stock' => $ingredient->target_stock,
                        'quantity' => $quantity, 'unit_cost' => $unitCost, 'total_cost' => $quantity * $unitCost,
                    ]);
                }
                $po->update(['total_amount' => $total]);
                $next = \Carbon\Carbon::parse($schedule->next_run_at)->add($schedule->frequency === 'weekly' ? '1 week' : '1 month');
                DB::table('recurring_order_schedules')->where('id', $schedule->id)->update(['next_run_at' => $next->toDateString(), 'updated_at' => now()]);
                $created++;
            }
        });
        $this->info("Generated {$created} recurring purchase order draft(s).");
        return self::SUCCESS;
    }
}
