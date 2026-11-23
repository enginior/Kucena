<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\User;
use App\Services\RecipeAvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecipeAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function recipe(array $ingredients): Recipe
    {
        $recipe = Recipe::create([
            'user_id' => $this->user->id,
            'name' => 'Test Recipe',
            'servings' => 2,
            'instructions' => ['Do the thing.'],
        ]);

        foreach ($ingredients as [$name, $qty, $unit]) {
            $ing = Ingredient::firstOrCreate(['name' => $name]);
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

    public function test_exact_quantity_match_is_available()
    {
        $recipe = $this->recipe([['Chicken', 1.0, 'kg']]);
        $this->addInventory('Chicken', 1.0, 'kg');

        $result = app(RecipeAvailabilityService::class)->summarize($recipe, $this->user);

        $this->assertEquals(1, $result['total']);
        $this->assertEquals(1, $result['available_count']);
        $this->assertEquals('available', $result['ingredients'][0]['status']);
    }

    public function test_insufficient_quantity_is_marked_insufficient()
    {
        $recipe = $this->recipe([['Chicken', 2.0, 'kg']]);
        $this->addInventory('Chicken', 1.0, 'kg');

        $result = app(RecipeAvailabilityService::class)->summarize($recipe, $this->user);

        $this->assertEquals('insufficient', $result['ingredients'][0]['status']);
        $this->assertEquals(0, $result['available_count']);
    }

    public function test_compatible_unit_conversion_counts_toward_available()
    {
        $recipe = $this->recipe([['Chicken', 1.0, 'kg']]);
        $this->addInventory('Chicken', 500, 'g');

        $result = app(RecipeAvailabilityService::class)->summarize($recipe, $this->user);

        $this->assertEquals('insufficient', $result['ingredients'][0]['status']);
        $this->assertEqualsWithDelta(0.5, $result['ingredients'][0]['available_quantity'], 0.001);
        $this->assertEquals(0, $result['available_count']);
    }

    public function test_sufficient_compatible_unit_conversion_is_available()
    {
        $recipe = $this->recipe([['Chicken', 0.5, 'kg']]);
        $this->addInventory('Chicken', 750, 'g');

        $result = app(RecipeAvailabilityService::class)->summarize($recipe, $this->user);

        $this->assertEquals('available', $result['ingredients'][0]['status']);
        $this->assertEquals(1, $result['available_count']);
    }

    public function test_missing_ingredient_is_marked_missing()
    {
        $recipe = $this->recipe([['Bay Leaves', 3, 'pcs']]);

        $result = app(RecipeAvailabilityService::class)->summarize($recipe, $this->user);

        $this->assertEquals('missing', $result['ingredients'][0]['status']);
        $this->assertEquals(0, $result['available_count']);
    }

    public function test_unsupported_unit_conversion_is_marked_for_manual_review()
    {
        $recipe = $this->recipe([['Tomato', 2, 'kg']]);
        $this->addInventory('Tomato', 5, 'pcs');

        $result = app(RecipeAvailabilityService::class)->summarize($recipe, $this->user);

        $this->assertEquals('manual', $result['ingredients'][0]['status']);
    }

    public function test_mixed_statuses_are_summarized_correctly()
    {
        $recipe = $this->recipe([
            ['Chicken', 1.0, 'kg'],
            ['Soy Sauce', 50, 'ml'],
            ['Bay Leaves', 3, 'pcs'],
        ]);
        $this->addInventory('Chicken', 1.5, 'kg');
        $this->addInventory('Soy Sauce', 500, 'ml');

        $result = app(RecipeAvailabilityService::class)->summarize($recipe, $this->user);

        $this->assertEquals(3, $result['total']);
        $this->assertEquals(2, $result['available_count']);
        $statuses = collect($result['ingredients'])->pluck('status');
        $this->assertContains('available', $statuses);
        $this->assertContains('missing', $statuses);
    }

    public function test_convertible_stock_is_not_masked_by_an_unconvertible_row()
    {
        $recipe = $this->recipe([['Soy Sauce', 60, 'ml']]);
        $this->addInventory('Soy Sauce', 320, 'ml');

        $product = \App\Models\Product::create([
            'name' => 'Silver Swan Soy Sauce',
            'brand' => 'Silver Swan',
            'ingredient_id' => \App\Models\Ingredient::where('name', 'Soy Sauce')->first()->id,
        ]);
        \App\Models\InventoryItem::create([
            'user_id' => $this->user->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit' => 'bottle',
        ]);

        $result = app(RecipeAvailabilityService::class)->summarize($recipe, $this->user);

        $this->assertEquals('available', $result['ingredients'][0]['status']);
        $this->assertEquals(1, $result['available_count']);
    }

    public function test_unsupported_conversion_still_marks_manual_when_convertible_stock_is_not_enough()
    {
        $recipe = $this->recipe([['Soy Sauce', 500, 'ml']]);
        $this->addInventory('Soy Sauce', 100, 'ml');

        $product = \App\Models\Product::create([
            'name' => 'Silver Swan Soy Sauce',
            'brand' => 'Silver Swan',
            'ingredient_id' => \App\Models\Ingredient::where('name', 'Soy Sauce')->first()->id,
        ]);
        \App\Models\InventoryItem::create([
            'user_id' => $this->user->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit' => 'bottle',
        ]);

        $result = app(RecipeAvailabilityService::class)->summarize($recipe, $this->user);

        $this->assertEquals('manual', $result['ingredients'][0]['status']);
    }
}
