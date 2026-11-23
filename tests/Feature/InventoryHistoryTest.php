<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_adding_stock_records_an_added_movement(): void
    {
        $item = $this->stock('Tomato', 5, 'pcs');

        $movement = InventoryMovement::first();

        $this->assertNotNull($movement);
        $this->assertSame('added', $movement->type);
        $this->assertEqualsWithDelta(5.0, $movement->quantity_change, 0.001);
        $this->assertEqualsWithDelta(5.0, $movement->quantity_after, 0.001);
        $this->assertSame($item->id, $movement->inventory_item_id);
        $this->assertSame('Tomato', $movement->label);
    }

    public function test_adjusting_quantity_records_the_difference(): void
    {
        $item = $this->stock('Garlic', 2, 'pcs');

        app(InventoryService::class)->update($item, [
            'type' => 'ingredient',
            'ingredient_id' => $item->ingredient_id,
            'quantity' => 6,
            'unit' => 'pcs',
            'expiration_date' => null,
            'notes' => null,
        ]);

        $movement = InventoryMovement::where('type', 'updated')->first();

        $this->assertNotNull($movement);
        $this->assertEqualsWithDelta(4.0, $movement->quantity_change, 0.001);
        $this->assertEqualsWithDelta(6.0, $movement->quantity_after, 0.001);
    }

    public function test_zero_quantity_additions_are_not_logged(): void
    {
        $this->stock('Onion', 0, 'pcs');

        $this->assertSame(0, InventoryMovement::count());
    }

    public function test_removing_an_item_records_a_movement_and_keeps_the_name(): void
    {
        $item = $this->stock('Pechay', 3, 'bundles');

        $this->actingAs($this->user)
            ->delete(route('inventory.destroy', $item))
            ->assertRedirect(route('inventory.index'));

        $this->assertDatabaseCount('inventory_items', 0);

        $movement = InventoryMovement::where('type', 'removed')->first();

        $this->assertNotNull($movement);
        $this->assertEqualsWithDelta(-3.0, $movement->quantity_change, 0.001);
        $this->assertNull($movement->inventory_item_id);
        $this->assertSame('Pechay', $movement->label);
    }

    public function test_history_page_lists_movements_and_filters_by_type(): void
    {
        $added = $this->stock('Kangkong', 2, 'bundles');

        $this->actingAs($this->user)
            ->get(route('inventory.history'))
            ->assertOk()
            ->assertSee('Kangkong')
            ->assertSee('Added');

        app(InventoryService::class)->consume($added, 1, null, 'Cooked: Adobo');

        $this->actingAs($this->user)
            ->get(route('inventory.history', ['type' => 'consumed']))
            ->assertOk()
            ->assertSee('Kangkong')
            ->assertDontSee('Added to inventory');
    }

    public function test_history_only_shows_the_current_users_movements(): void
    {
        $other = User::factory()->create();

        $this->stock('My Secret Ingredient', 1, 'pcs');

        app(InventoryService::class)->add([
            'type' => 'ingredient',
            'ingredient_id' => Ingredient::create(['name' => 'Other Secret Ingredient'])->id,
            'quantity' => 1,
            'unit' => 'pcs',
        ], $other);

        $this->actingAs($this->user)
            ->get(route('inventory.history'))
            ->assertOk()
            ->assertSee('My Secret Ingredient')
            ->assertDontSee('Other Secret Ingredient');
    }

    /**
     * Put stock in the inventory for the current user.
     */
    protected function stock(string $ingredient, float $quantity, string $unit): InventoryItem
    {
        $ingredient = Ingredient::firstOrCreate(['name' => $ingredient]);

        return app(InventoryService::class)->add([
            'type' => 'ingredient',
            'ingredient_id' => $ingredient->id,
            'quantity' => $quantity,
            'unit' => $unit,
        ], $this->user);
    }
}
