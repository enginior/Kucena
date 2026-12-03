<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\Recipe;
use App\Models\User;
use App\Services\RecipeAvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecipeAvailabilityStatusTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function recipe(string $name, array $ingredients): Recipe
    {
        $recipe = Recipe::create([
            'user_id' => $this->user->id,
            'name' => $name,
            'servings' => 2,
            'instructions' => ['Do the thing.'],
        ]);

        foreach ($ingredients as [$ingredientName, $qty, $unit]) {
            $ing = Ingredient::firstOrCreate(['name' => $ingredientName]);
            $recipe->recipeIngredients()->create([
                'ingredient_id' => $ing->id,
                'quantity' => $qty,
                'unit' => $unit,
            ]);
        }

        return $recipe->load('recipeIngredients.ingredient');
    }

    private function addInventory(string $ingredientName, float $qty, string $unit): void
    {
        $ing = Ingredient::firstOrCreate(['name' => $ingredientName]);
        InventoryItem::create([
            'user_id' => $this->user->id,
            'ingredient_id' => $ing->id,
            'quantity' => $qty,
            'unit' => $unit,
        ]);
    }

    public function test_recipe_with_all_ingredients_available_is_ready(): void
    {
        $recipe = $this->recipe('Chicken Adobo', [
            ['Chicken', 1, 'kg'],
            ['Soy Sauce', 60, 'ml'],
        ]);
        $this->addInventory('Chicken', 2, 'kg');
        $this->addInventory('Soy Sauce', 100, 'ml');

        $this->assertEquals('ready', app(RecipeAvailabilityService::class)->status($recipe, $this->user));
    }

    public function test_recipe_with_partial_ingredients_is_almost(): void
    {
        $recipe = $this->recipe('Sinigang', [
            ['Pork', 1, 'kg'],
            ['Tomato', 2, 'pcs'],
        ]);
        $this->addInventory('Pork', 2, 'kg');

        $this->assertEquals('almost', app(RecipeAvailabilityService::class)->status($recipe, $this->user));
    }

    public function test_recipe_with_no_available_ingredients_is_not_ready(): void
    {
        $recipe = $this->recipe('Adobong Sitaw', [
            ['String Beans', 1, 'bundle'],
            ['Garlic', 4, 'cloves'],
        ]);

        $this->assertEquals('not-ready', app(RecipeAvailabilityService::class)->status($recipe, $this->user));
    }

    public function test_recipe_without_ingredients_is_unknown(): void
    {
        $recipe = $this->recipe('Empty Recipe', []);

        $this->assertEquals('unknown', app(RecipeAvailabilityService::class)->status($recipe, $this->user));
    }

    public function test_recipe_with_manual_review_ingredient_is_not_ready(): void
    {
        $recipe = $this->recipe('Mixed Units', [
            ['Tomato', 2, 'kg'],
        ]);
        $this->addInventory('Tomato', 5, 'pcs');

        $this->assertEquals('not-ready', app(RecipeAvailabilityService::class)->status($recipe, $this->user));
    }

    public function test_batch_statuses_maps_each_recipe_correctly(): void
    {
        $ready = $this->recipe('Ready Me', [['Chicken', 1, 'kg']]);
        $almost = $this->recipe('Almost Me', [['Chicken', 1, 'kg'], ['Tomato', 2, 'pcs']]);
        $notReady = $this->recipe('Empty Pantry Me', [['Tomato', 2, 'pcs']]);
        $unknown = $this->recipe('No Ingredients Me', []);

        $this->addInventory('Chicken', 1.5, 'kg');

        $statuses = app(RecipeAvailabilityService::class)->statuses(
            new \Illuminate\Database\Eloquent\Collection([$ready, $almost, $notReady, $unknown]),
            $this->user,
        );

        $this->assertEquals([
            $ready->id => 'ready',
            $almost->id => 'almost',
            $notReady->id => 'not-ready',
            $unknown->id => 'unknown',
        ], $statuses);
    }

    public function test_ready_filter_shows_only_ready_recipes(): void
    {
        $ready = $this->recipe('Ready Me', [['Chicken', 1, 'kg']]);
        $this->recipe('Almost Me', [['Chicken', 1, 'kg'], ['Tomato', 2, 'pcs']]);
        $this->addInventory('Chicken', 1.5, 'kg');

        $this->actingAs($this->user)
            ->get(route('recipes.index', ['filter' => 'ready']))
            ->assertOk()
            ->assertSee($ready->name)
            ->assertDontSee('Almost Me');
    }

    public function test_almost_filter_shows_only_almost_recipes(): void
    {
        $alwaysReady = $this->recipe('Always Ready', [['Salt', 1, 'tsp']]);
        $this->addInventory('Salt', 10, 'tsp');

        $almost = $this->recipe('Almost Me', [['Chicken', 1, 'kg'], ['Tomato', 2, 'pcs']]);
        $this->addInventory('Chicken', 1.5, 'kg');

        $this->actingAs($this->user)
            ->get(route('recipes.index', ['filter' => 'almost']))
            ->assertOk()
            ->assertSee($almost->name)
            ->assertDontSee($alwaysReady->name);
    }

    public function test_index_passes_statuses_for_badges(): void
    {
        $recipe = $this->recipe('Missing Stuff', [['Bay Leaves', 3, 'pcs']]);

        $this->actingAs($this->user)
            ->get(route('recipes.index'))
            ->assertOk()
            ->assertSee($recipe->name)
            ->assertSee('Missing items');
    }

    public function test_suggested_filter_prioritizes_recipes_using_expiring_ingredients(): void
    {
        $steady = $this->recipe('Steady Dish', [['Salt', 1, 'tsp']]);
        $expiringDish = $this->recipe('Banana Fritters', [['Saba Banana', 2, 'pcs']]);
        $unavailable = $this->recipe('No Stock Dish', [['Truffle', 1, 'pcs']]);

        $this->addInventory('Salt', 10, 'tsp');
        InventoryItem::create([
            'user_id' => $this->user->id,
            'ingredient_id' => Ingredient::where('name', 'Saba Banana')->first()->id,
            'quantity' => 4,
            'unit' => 'pcs',
            'expiration_date' => now()->addDays(2),
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('recipes.index', ['filter' => 'suggested']))
            ->assertOk()
            ->assertSee('Uses expiring: Saba Banana')
            ->assertDontSee($unavailable->name);

        $orderedIds = $response->viewData('recipes')->pluck('id')->all();
        $this->assertSame([$expiringDish->id, $steady->id], $orderedIds);
    }
}