<?php

namespace Tests\Feature;

use App\Services\SupplierPerformanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventory;
use Tests\TestCase;

/** F19 */
class SupplierPerformanceTest extends TestCase
{
    use RefreshDatabase, BuildsInventory;

    public function test_rates_are_calculated_per_supplier(): void
    {
        $manager = $this->user('manager');
        $item = $this->ingredient('Potato', 0);

        // Fresh Farms: one on time (100/100 accepted), one late (80/100 accepted)
        $onTime = $this->approvedOrder($item, 100, 2, 'Fresh Farms', now()->addDay()->toDateString());
        $this->deliverAndReceive($manager, $onTime, 100);
        $late = $this->approvedOrder($item, 100, 2, 'Fresh Farms', now()->subDay()->toDateString());
        $this->deliverAndReceive($manager, $late, 80, 20);

        // Other supplier with no expected date
        $other = $this->approvedOrder($item, 50, 2, 'Agro Ltd');
        $this->deliverAndReceive($manager, $other, 50);

        $rows = app(SupplierPerformanceService::class)->evaluate()->keyBy('supplier');

        $this->assertEquals(50.0, $rows['Fresh Farms']['on_time_rate']);
        $this->assertEquals(90.0, $rows['Fresh Farms']['accepted_rate']);
        $this->assertNull($rows['Agro Ltd']['on_time_rate']);
        $this->assertEquals(100.0, $rows['Agro Ltd']['accepted_rate']);

        $filtered = app(SupplierPerformanceService::class)->evaluate('Agro Ltd');
        $this->assertCount(1, $filtered);
        $this->assertCount(0, app(SupplierPerformanceService::class)->evaluate(null, now()->addDays(2)->toDateString()));
    }
}
