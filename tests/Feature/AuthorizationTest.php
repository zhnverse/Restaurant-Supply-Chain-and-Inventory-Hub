<?php

namespace Tests\Feature;

use App\Models\IngredientSubstitution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventory;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase, BuildsInventory;

    public function test_staff_cannot_approve_purchase_orders(): void
    {
        $po = $this->approvedOrder($this->ingredient('Rice', 0), 5, 10);
        $po->update(['status' => 'draft']);

        $this->actingAs($this->user('staff'))
            ->post(route('purchase-orders.approve', $po->id))
            ->assertForbidden();

        $this->assertSame('draft', $po->fresh()->status);
    }

    public function test_staff_cannot_create_substitution_rules(): void
    {
        $a = $this->ingredient('Butter', 10);
        $b = $this->ingredient('Ghee', 10);

        $this->actingAs($this->user('staff'))
            ->post(route('substitutions.rules.store'), [
                'ingredient_id' => $a->id, 'substitute_ingredient_id' => $b->id, 'conversion_ratio' => 1,
            ])->assertForbidden();

        $this->assertSame(0, IngredientSubstitution::count());
    }

    public function test_quick_login_is_disabled_outside_local(): void
    {
        $this->user('manager');
        $this->get(route('login.quick', 'manager'))->assertNotFound();
        $this->assertGuest();
    }

    public function test_every_new_page_loads_for_a_manager(): void
    {
        $this->ingredient('Rice', 5);
        $manager = $this->user('manager');

        foreach ([
            'inventory.traceability', 'substitutions.index', 'returns.index', 'ledger.index', 'analytics.suppliers',
            'quotations.index', 'recurring-orders.index', 'delivery-receipts.index', 'order-tracking.index',
            'supplier-pricing.index', 'deliveries.index', 'margins.index', 'disputes.index', 'invoices.index',
        ] as $route) {
            $this->actingAs($manager)->get(route($route))->assertOk();
        }
    }
}
