<?php

namespace Tests\Feature;

use App\Models\CookedEntry;
use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Recipe;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\RecipeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CookingTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_cooking_a_recipe_records_a_cooked_entry(): void
    {
        $recipe = $this->recipe(['name' => 'Garlic Rice']);

        $this->actingAs($this->user)
            ->post(route('recipes.cook', $recipe))
            ->assertRedirect(route('recipes.show', $recipe))
            ->assertSessionHas('status');

        $this->assertDatabaseCount('cooked_entries', 1);
        $this->assertDatabaseHas('cooked_entries', [
            'user_id' => $this->user->id,
            'recipe_id' => $recipe->id,
        ]);
    }

    public function test_cooking_deducts_stock_using_compatible_units(): void
    {
        $recipe = $this->recipe([
            'name' => 'Chicken Adobo',
            'ingredients' => [['name' => 'Chicken', 'quantity' => 0.5, 'unit' => 'kg']],
        ]);

        $item = $this->stock('Chicken', 1000, 'g');

        $this->actingAs($this->user)
            ->post(route('recipes.cook', $recipe), ['deduct' => '1'])
            ->assertSessionHas('status');

        $this->assertEqualsWithDelta(500.0, (float) $item->fresh()->quantity, 0.001);

        $movement = InventoryMovement::where('type', 'consumed')->first();
        $this->assertNotNull($movement);
        $this->assertEqualsWithDelta(500.0, abs($movement->quantity_change), 0.001);
        $this->assertSame($recipe->id, $movement->recipe_id);
        $this->assertEqualsWithDelta(500.0, (float) $movement->quantity_after, 0.001);
    }

    public function test_cooking_without_deduct_leaves_inventory_untouched(): void
    {
        $recipe = $this->recipe([
            'name' => 'Sinigang',
            'ingredients' => [['name' => 'Pork Belly', 'quantity' => 1, 'unit' => 'kg']],
        ]);

        $item = $this->stock('Pork Belly', 2, 'kg');

        $this->actingAs($this->user)
            ->post(route('recipes.cook', $recipe))
            ->assertSessionHas('status')
            ->assertSessionMissing('warning');

        $this->assertEqualsWithDelta(2.0, (float) $item->fresh()->quantity, 0.001);
        $this->assertDatabaseCount('cooked_entries', 1);
        $this->assertDatabaseCount('inventory_movements', 1); // only the initial add
    }

    public function test_short_stock_is_deducted_as_far_as_possible_and_reported(): void
    {
        $recipe = $this->recipe([
            'name' => 'Pancit',
            'ingredients' => [['name' => 'Noodles', 'quantity' => 2, 'unit' => 'kg']],
        ]);

        $item = $this->stock('Noodles', 500, 'g');

        $this->actingAs($this->user)
            ->post(route('recipes.cook', $recipe), ['deduct' => '1'])
            ->assertSessionHas('warning');

        $this->assertEqualsWithDelta(0.0, (float) $item->fresh()->quantity, 0.001);
        $this->assertDatabaseCount('cooked_entries', 1);
    }

    public function test_soonest_expiring_stock_is_used_first(): void
    {
        $recipe = $this->recipe([
            'name' => 'Ginisang Gulay',
            'ingredients' => [['name' => 'Pechay', 'quantity' => 500, 'unit' => 'g']],
        ]);

        $soon = $this->stock('Pechay', 200, 'g', now()->addDays(2)->toDateString());
        $later = $this->stock('Pechay', 1000, 'g', now()->addDays(20)->toDateString());

        $this->actingAs($this->user)
            ->post(route('recipes.cook', $recipe), ['deduct' => '1'])
            ->assertSessionHas('status');

        $this->assertEqualsWithDelta(0.0, (float) $soon->fresh()->quantity, 0.001);
        $this->assertEqualsWithDelta(700.0, (float) $later->fresh()->quantity, 0.001);
    }

    public function test_unknown_units_are_not_guessed_at(): void
    {
        $recipe = $this->recipe([
            'name' => 'Secret Dish',
            'ingredients' => [['name' => 'Mystery Powder', 'quantity' => 1, 'unit' => null]],
        ]);

        $item = $this->stock('Mystery Powder', 3, 'packs');

        $this->actingAs($this->user)
            ->post(route('recipes.cook', $recipe), ['deduct' => '1'])
            ->assertSessionHas('warning');

        $this->assertEqualsWithDelta(3.0, (float) $item->fresh()->quantity, 0.001);
        $this->assertSame(0, InventoryMovement::where('type', 'consumed')->count());
    }

    public function test_a_user_cannot_cook_another_users_recipe(): void
    {
        $other = User::factory()->create();
        $recipe = app(RecipeService::class)->create(['name' => 'Not Yours'], $other);

        $this->actingAs($this->user)
            ->post(route('recipes.cook', $recipe))
            ->assertForbidden();

        $this->assertDatabaseCount('cooked_entries', 0);
    }

    public function test_recently_cooked_page_lists_entries_newest_first(): void
    {
        $recipe = $this->recipe(['name' => 'Chicken Adobo']);

        CookedEntry::create([
            'user_id' => $this->user->id,
            'recipe_id' => $recipe->id,
            'cooked_at' => now()->subDay(),
        ]);

        $this->actingAs($this->user)
            ->get(route('cooked.index'))
            ->assertOk()
            ->assertSee('Chicken Adobo')
            ->assertSee('Recently Cooked');
    }

    public function test_recipe_page_shows_how_often_it_was_cooked(): void
    {
        $recipe = $this->recipe(['name' => 'Adobo']);

        $this->actingAs($this->user)->post(route('recipes.cook', $recipe));

        $this->actingAs($this->user)
            ->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertSee('Cooked 1 time');
    }

    public function test_cooking_with_scale_deducts_scaled_ingredient_quantities(): void
    {
        $recipe = $this->recipe([
            'name' => 'Adobo',
            'servings' => 2,
            'ingredients' => [['name' => 'Chicken', 'quantity' => 0.5, 'unit' => 'kg']],
        ]);

        $item = $this->stock('Chicken', 2000, 'g');

        $this->actingAs($this->user)
            ->post(route('recipes.cook', $recipe), [
                'deduct' => '1',
                'scale' => '2',
            ])
            ->assertRedirect(route('recipes.show', $recipe));

        $this->assertEqualsWithDelta(1000.0, (float) $item->fresh()->quantity, 0.001);
    }

    public function test_cooking_with_redirect_back_returns_to_referring_page(): void
    {
        $recipe = $this->recipe(['name' => 'Sinigang']);

        $this->actingAs($this->user)
            ->from('/')
            ->post(route('recipes.cook', $recipe), [
                'deduct' => '1',
                'redirect_back' => '1',
            ])
            ->assertRedirect('/')
            ->assertSessionHas('status');
    }

    /**
     * Create a recipe owned by the current user.
     */
    protected function recipe(array $data): Recipe
    {
        return app(RecipeService::class)->create($data, $this->user);
    }

    /**
     * Put stock in the inventory for the current user.
     */
    protected function stock(string $ingredient, float $quantity, string $unit, ?string $expiration = null): InventoryItem
    {
        $ingredient = Ingredient::firstOrCreate(['name' => $ingredient]);

        return app(InventoryService::class)->add([
            'type' => 'ingredient',
            'ingredient_id' => $ingredient->id,
            'quantity' => $quantity,
            'unit' => $unit,
            'expiration_date' => $expiration,
        ], $this->user);
    }
}
