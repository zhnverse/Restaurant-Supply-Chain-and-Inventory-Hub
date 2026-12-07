<?php

namespace Tests\Feature;

use App\Models\IngredientSubstitution;
use App\Models\Sale;
use App\Models\SubstitutionRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventory;
use Tests\TestCase;

/** F18 */
class SubstitutionTest extends TestCase
{
    use RefreshDatabase, BuildsInventory;

    private function setUpShortage(): array
    {
        $butter = $this->ingredient('Butter', 4);
        $ghee = $this->ingredient('Ghee', 20);
        $dish = $this->dish('Paratha', [$butter->id => 5]);
        IngredientSubstitution::create([
            'ingredient_id' => $butter->id, 'substitute_ingredient_id' => $ghee->id, 'conversion_ratio' => 0.8,
        ]);

        return [$butter, $ghee, $dish];
    }

    public function test_approved_request_uses_available_stock_then_substitute(): void
    {
        [$butter, $ghee, $dish] = $this->setUpShortage();
        $staff = $this->user('staff');
        $manager = $this->user('manager');

        // 2 parathas need 10 butter; 4 available, shortage 6 → 6 × 0.8 = 4.8 ghee
        $this->actingAs($staff)->post(route('substitutions.requests.store'), ['dish_id' => $dish->id, 'quantity' => 2])
            ->assertSessionHasNoErrors();

        $request = SubstitutionRequest::firstOrFail();
        $this->assertSame('pending', $request->status);
        $this->assertEquals(4.0, (float) $butter->fresh()->current_stock, 'no stock moves before approval');

        $this->actingAs($manager)->post(route('substitutions.requests.approve', $request))->assertSessionHasNoErrors();

        $this->assertSame('approved', $request->fresh()->status);
        $this->assertNotNull($request->fresh()->sale_id);
        $this->assertEquals(0.0, (float) $butter->fresh()->current_stock);
        $this->assertEquals(15.2, (float) $ghee->fresh()->current_stock);

        $this->actingAs($manager)->get(route('substitutions.index', ['dish_id' => $dish->id, 'quantity' => 3]))
            ->assertOk()->assertSee('Paratha')->assertSee('Approved');
        $this->actingAs($manager)->get(route('inventory.traceability', ['ingredient_id' => $ghee->id]))
            ->assertOk()->assertSee('Used as substitute');
    }

    public function test_rejected_request_changes_no_stock(): void
    {
        [$butter, $ghee, $dish] = $this->setUpShortage();
        $manager = $this->user('manager');

        $this->actingAs($this->user('staff'))->post(route('substitutions.requests.store'), ['dish_id' => $dish->id, 'quantity' => 2]);
        $request = SubstitutionRequest::firstOrFail();

        $this->actingAs($manager)->post(route('substitutions.requests.reject', $request), ['manager_notes' => 'Customer allergy'])
            ->assertSessionHasNoErrors();

        $this->assertSame('rejected', $request->fresh()->status);
        $this->assertSame(0, Sale::count());
        $this->assertEquals(4.0, (float) $butter->fresh()->current_stock);
        $this->assertEquals(20.0, (float) $ghee->fresh()->current_stock);
    }

    public function test_request_refused_when_substitute_is_short_too(): void
    {
        $butter = $this->ingredient('Butter', 0);
        $ghee = $this->ingredient('Ghee', 1);
        $dish = $this->dish('Paratha', [$butter->id => 5]);
        IngredientSubstitution::create(['ingredient_id' => $butter->id, 'substitute_ingredient_id' => $ghee->id, 'conversion_ratio' => 1]);

        $this->actingAs($this->user('staff'))
            ->post(route('substitutions.requests.store'), ['dish_id' => $dish->id, 'quantity' => 1])
            ->assertSessionHasErrors('request');

        $this->assertSame(0, SubstitutionRequest::count());
    }

    public function test_approval_fails_if_stock_ran_out_after_request(): void
    {
        [$butter, $ghee, $dish] = $this->setUpShortage();
        $this->actingAs($this->user('staff'))->post(route('substitutions.requests.store'), ['dish_id' => $dish->id, 'quantity' => 2]);
        $ghee->update(['current_stock' => 1]);

        $this->actingAs($this->user('manager'))
            ->post(route('substitutions.requests.approve', SubstitutionRequest::first()))
            ->assertSessionHasErrors('approve');

        $this->assertSame('pending', SubstitutionRequest::first()->status);
    }

    public function test_ingredient_cannot_substitute_itself(): void
    {
        $butter = $this->ingredient('Butter', 1);

        $this->actingAs($this->user('manager'))
            ->post(route('substitutions.rules.store'), [
                'ingredient_id' => $butter->id, 'substitute_ingredient_id' => $butter->id, 'conversion_ratio' => 1,
            ])->assertSessionHasErrors('substitute_ingredient_id');
    }
}
