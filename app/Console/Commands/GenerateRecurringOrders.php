<?php

namespace App\Console\Commands;

use App\Services\RecurringOrderService;
use Illuminate\Console\Command;

/** F8: scheduled daily at 00:05 (routes/console.php). */
class GenerateRecurringOrders extends Command
{
    protected $signature = 'orders:generate-recurring';
    protected $description = 'Generate draft purchase orders for due recurring schedules';

    public function handle(RecurringOrderService $service): int
    {
        $created = $service->generateDue();
        $this->info('Generated ' . count($created) . ' recurring purchase order draft(s).');

        return self::SUCCESS;
    }
}
