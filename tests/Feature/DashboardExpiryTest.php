<?php

namespace Tests\Feature;

use App\Models\IngredientBatch;
use App\Services\BatchExpiryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventory;
use Tests\TestCase;

/** F2 on the dashboard: the expiry alerts follow the same rules as the batch page. */
class DashboardExpiryTest extends TestCase
{
    use RefreshDatabase, BuildsInventory;

    /** One batch of milk per entry: batch number => [days until expiry, quantity left]. */
    private function batches(array $batches): void
    {
        $milk = $this->ingredient('Milk', 0);

        foreach ($batches as $number => [$days, $left]) {
            IngredientBatch::create([
                'ingredient_id' => $milk->id, 'batch_number' => $number,
                'quantity' => 5, 'remaining_quantity' => $left,
                'expiry_date' => now()->addDays($days)->toDateString(), 'cost_per_unit' => 10,
            ]);
        }
    }

    public function test_dashboard_numbers_match_the_batch_page(): void
    {
        $this->batches([
            'OLD-1'   => [-2, 5],  // expired
            'TODAY-1' => [0, 5],   // expires today: not expired, expiring soon
            'WEEK-1'  => [7, 5],   // last day of the 7-day window
            'LATER-1' => [20, 5],  // outside the window
        ]);
        $counts = app(BatchExpiryService::class)->counts(BatchExpiryService::DEFAULT_WINDOW);

        $this->actingAs($this->user('staff'))->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['expired_batches'] === $counts['expired']
                && $stats['expiring_soon_batches'] === $counts['warning'])
            ->assertViewHas('expiringSoonBatches', fn ($batches) => $batches->pluck('batch_number')->sort()->values()->all() === ['TODAY-1', 'WEEK-1']);

        $this->assertSame(1, $counts['expired']);
        $this->assertSame(2, $counts['warning']);
    }

    public function test_used_up_batches_do_not_raise_expiry_alerts(): void
    {
        $this->batches([
            'EMPTY-OLD'  => [-2, 0],  // expired, but nothing left in it
            'EMPTY-SOON' => [2, 0],   // expiring soon, but nothing left in it
            'FULL-SOON'  => [2, 3],
        ]);

        $counts = app(BatchExpiryService::class)->counts(BatchExpiryService::DEFAULT_WINDOW);
        $this->assertSame(['expired' => 0, 'critical' => 1, 'warning' => 1], $counts);

        $this->actingAs($this->user('staff'))->get(route('dashboard'))
            ->assertOk()
            ->assertSee('1 ingredient batch(es)')
            ->assertDontSee('EMPTY-SOON');
    }

    public function test_used_up_batches_are_still_listed_under_all_batches(): void
    {
        $this->batches(['EMPTY-SOON' => [2, 0]]);

        $this->actingAs($this->user('staff'))->get(route('batches.index'))
            ->assertOk()
            ->assertSee('EMPTY-SOON');
    }

    public function test_the_banner_names_the_window_it_uses(): void
    {
        $this->batches(['SOON-1' => [1, 5]]);

        $this->actingAs($this->user('staff'))->get(route('dashboard'))
            ->assertOk()
            ->assertSee('expiring within the next ' . BatchExpiryService::DEFAULT_WINDOW . ' days');
    }
}
