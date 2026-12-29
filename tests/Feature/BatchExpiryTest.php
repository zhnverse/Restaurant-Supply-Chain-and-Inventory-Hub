<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\IngredientBatch;
use App\Models\StockMovement;
use App\Services\BatchExpiryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventory;
use Tests\TestCase;

/** F2 — Batch expiry monitoring */
class BatchExpiryTest extends TestCase
{
    use RefreshDatabase, BuildsInventory;

    /** Ingredient with one batch per entry: batch number => days until expiry (null = no expiry date). */
    private function batches(array $expiries): Ingredient
    {
        $ingredient = $this->ingredient('Milk', 0);

        foreach ($expiries as $number => $days) {
            IngredientBatch::create([
                'ingredient_id' => $ingredient->id,
                'batch_number' => $number,
                'quantity' => 5,
                'remaining_quantity' => 5,
                'expiry_date' => $days === null ? null : now()->addDays($days)->toDateString(),
                'cost_per_unit' => 10,
            ]);
        }

        return $ingredient;
    }

    public function test_only_the_allowed_warning_windows_are_accepted(): void
    {
        $expiry = app(BatchExpiryService::class);

        foreach ([3, 7, 14, 30, '14'] as $allowed) {
            $this->assertSame((int) $allowed, $expiry->window($allowed));
        }

        foreach ([null, '', 0, -5, 5, 365, 'abc', '7days'] as $invalid) {
            $this->assertSame(BatchExpiryService::DEFAULT_WINDOW, $expiry->window($invalid));
        }
    }

    public function test_each_filter_tab_shows_the_right_batches(): void
    {
        $staff = $this->user('staff');
        $this->batches([
            'OLD-1' => -2,      // expired
            'TODAY-1' => 0,     // expires today: critical, not expired
            'SOON-1' => 3,      // critical
            'WEEK-1' => 6,      // warning window of 7 days
            'LATER-1' => 20,    // fresh in a 7-day window, warning in a 30-day window
            'NOEXP-1' => null,  // no expiry date: always fresh
        ]);

        $page = fn (array $query) => $this->actingAs($staff)->get(route('batches.index', $query))->assertOk();

        $page(['status' => 'expired'])
            ->assertSee('OLD-1')->assertDontSee('TODAY-1')->assertDontSee('SOON-1');

        $page(['status' => 'critical'])
            ->assertSee('TODAY-1')->assertSee('SOON-1')
            ->assertDontSee('OLD-1')->assertDontSee('WEEK-1');

        $page(['status' => 'warning', 'window' => 7])
            ->assertSee('TODAY-1')->assertSee('WEEK-1')
            ->assertDontSee('OLD-1')->assertDontSee('LATER-1');

        $page(['status' => 'warning', 'window' => 30])->assertSee('LATER-1');

        $page(['status' => 'fresh', 'window' => 7])
            ->assertSee('LATER-1')->assertSee('NOEXP-1')
            ->assertDontSee('WEEK-1')->assertDontSee('OLD-1');
    }

    public function test_count_cards_match_the_filter_tabs(): void
    {
        $this->batches(['OLD-1' => -2, 'TODAY-1' => 0, 'SOON-1' => 3, 'WEEK-1' => 6, 'LATER-1' => 20]);
        $expiry = app(BatchExpiryService::class);

        $this->assertSame(['expired' => 1, 'critical' => 2, 'warning' => 3], $expiry->counts(7));
        $this->assertSame(4, $expiry->counts(30)['warning']);

        foreach (['expired', 'critical', 'warning'] as $status) {
            $this->assertSame($expiry->counts(7)[$status], $expiry->query($status, 7)->count());
        }
    }

    public function test_an_invalid_window_falls_back_to_seven_days(): void
    {
        $staff = $this->user('staff');
        $this->batches(['WEEK-1' => 6, 'LATER-1' => 20]);

        $this->actingAs($staff)
            ->get(route('batches.index', ['status' => 'warning', 'window' => 999]))
            ->assertOk()
            ->assertViewHas('window', 7)
            ->assertSee('WEEK-1')
            ->assertDontSee('LATER-1');
    }

    public function test_expired_stock_is_shown_separately_from_usable_stock(): void
    {
        $staff = $this->user('staff');
        $egg = $this->ingredient('Egg', 0);

        $this->actingAs($staff)->post(route('batches.store'), [
            'ingredient_id' => $egg->id, 'batch_number' => 'EGG-1', 'quantity' => 30,
            'expiry_date' => now()->addDays(5)->toDateString(), 'cost_per_unit' => 12,
        ])->assertSessionHasNoErrors();

        // Registering a batch adds stock and logs one stock movement (F20).
        $batchId = IngredientBatch::where('batch_number', 'EGG-1')->value('id');
        $this->assertSame(1, StockMovement::where('batch_id', $batchId)->count());

        IngredientBatch::whereKey($batchId)->update(['expiry_date' => now()->subDay()->toDateString()]);

        $this->assertSame(
            ['recorded' => 30.0, 'usable' => 0.0, 'expired' => 30.0],
            app(BatchExpiryService::class)->stockTotals()
        );

        $this->actingAs($staff)->get(route('batches.index'))
            ->assertOk()
            ->assertViewHas('totalExpiredQuantity', 30.0);
    }

    public function test_pagination_links_keep_the_chosen_filter(): void
    {
        $staff = $this->user('staff');
        $this->batches(array_fill_keys(array_map(fn ($i) => "OLD-$i", range(1, 16)), -1));

        $this->actingAs($staff)
            ->get(route('batches.index', ['status' => 'expired', 'window' => 14]))
            ->assertOk()
            ->assertSee('status=expired', false)
            ->assertSee('window=14', false);
    }
}
