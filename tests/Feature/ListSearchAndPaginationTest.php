<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListSearchAndPaginationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function makeRecipe(string $name): Recipe
    {
        return Recipe::create([
            'user_id' => $this->user->id,
            'name' => $name,
            'servings' => 2,
        ]);
    }

    public function test_recipes_index_paginates_the_list(): void
    {
        for ($i = 1; $i <= 13; $i++) {
            $this->makeRecipe("Recipe {$i}");
        }

        $this->actingAs($this->user)
            ->get(route('recipes.index'))
            ->assertOk()
            ->assertSee('Recipe 1')
            ->assertDontSee('Recipe 9');

        $this->actingAs($this->user)
            ->get(route('recipes.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Recipe 9')
            ->assertDontSee('Recipe 1');
    }

    public function test_recipes_index_searches_by_name(): void
    {
        $this->makeRecipe('Chicken Adobo');
        $this->makeRecipe('Sinigang na Baboy');
        $this->makeRecipe('Adobong Sitaw');

        $this->actingAs($this->user)
            ->get(route('recipes.index', ['q' => 'adobo']))
            ->assertOk()
            ->assertSee('Chicken Adobo')
            ->assertSee('Adobong Sitaw')
            ->assertDontSee('Sinigang na Baboy');
    }

    public function test_recipes_index_searches_by_source_name(): void
    {
        Recipe::create([
            'user_id' => $this->user->id,
            'name' => 'Sinigang na Baboy',
            'source_name' => 'Panlasang Pinoy',
            'servings' => 4,
        ]);
        Recipe::create([
            'user_id' => $this->user->id,
            'name' => 'Sinigang na Baboy',
            'source_name' => 'Knorr PH',
            'servings' => 4,
        ]);

        $this->actingAs($this->user)
            ->get(route('recipes.index', ['q' => 'Knorr']))
            ->assertOk()
            ->assertSee('Knorr PH')
            ->assertDontSee('Panlasang Pinoy');
    }

    public function test_recipes_search_does_not_leak_other_users_recipes(): void
    {
        $other = User::factory()->create();
        Recipe::create(['user_id' => $other->id, 'name' => 'Other Users Special Dish']);
        $this->makeRecipe('My Special Dish');

        $this->actingAs($this->user)
            ->get(route('recipes.index', ['q' => 'Special']))
            ->assertOk()
            ->assertSee('My Special Dish')
            ->assertDontSee('Other Users Special Dish');
    }

    public function test_recipes_search_combines_with_availability_filter(): void
    {
        $ready = $this->makeRecipe('Ready Porkchop');
        $ing = Ingredient::firstOrCreate(['name' => 'Pork Chop']);
        $ready->recipeIngredients()->create(['ingredient_id' => $ing->id, 'quantity' => 2, 'unit' => 'pcs']);
        InventoryItem::create([
            'user_id' => $this->user->id,
            'ingredient_id' => $ing->id,
            'quantity' => 5,
            'unit' => 'pcs',
        ]);

        $almost = $this->makeRecipe('Almost Porkchop');
        $almost->recipeIngredients()->create(['ingredient_id' => $ing->id, 'quantity' => 2, 'unit' => 'pcs']);
        $almost->recipeIngredients()->create(['ingredient_id' => Ingredient::firstOrCreate(['name' => 'Ketchup'])->id, 'quantity' => 1, 'unit' => 'pcs']);

        $this->actingAs($this->user)
            ->get(route('recipes.index', ['q' => 'porkchop', 'filter' => 'ready']))
            ->assertOk()
            ->assertSee('Ready Porkchop')
            ->assertDontSee('Almost Porkchop');
    }

    public function test_ingredients_index_paginates_and_searches(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            Ingredient::create(['name' => "Ingredient {$i}"]);
        }

        $this->actingAs($this->user)
            ->get(route('inventory.ingredients.index'))
            ->assertOk()
            ->assertSee('Ingredient 1')
            ->assertDontSee('Ingredient 9');

        $this->actingAs($this->user)
            ->get(route('inventory.ingredients.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Ingredient 9')
            ->assertDontSee('Ingredient 1');

        $this->actingAs($this->user)
            ->get(route('inventory.ingredients.index', ['q' => 'Ingredient 25']))
            ->assertOk()
            ->assertSee('Ingredient 25')
            ->assertDontSee('Ingredient 1');
    }

    public function test_inventory_index_searches_by_name(): void
    {
        $chicken = Ingredient::firstOrCreate(['name' => 'Chicken']);
        $fish = Ingredient::firstOrCreate(['name' => 'Fish']);

        InventoryItem::create([
            'user_id' => $this->user->id,
            'ingredient_id' => $chicken->id,
            'quantity' => 1,
            'unit' => 'kg',
        ]);
        InventoryItem::create([
            'user_id' => $this->user->id,
            'ingredient_id' => $fish->id,
            'quantity' => 1,
            'unit' => 'kg',
            'notes' => 'river fish fillet',
        ]);

        $this->actingAs($this->user)
            ->get(route('inventory.index', ['filter' => 'chicken']))
            ->assertOk()
            ->assertSee('Chicken')
            ->assertDontSee('river fish fillet');
    }
}