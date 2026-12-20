<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\Recipe;
use App\Services\RecipeAvailabilityService;
use App\Services\RecipeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecipeCrudTest extends TestCase
{
    use RefreshDatabase;

    protected \App\Models\User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = \App\Models\User::factory()->create();
    }

    public function test_a_recipe_can_be_created_with_ingredients_via_http()
    {
        $this->actingAs($this->user)
            ->from('/recipes')
            ->post(route('recipes.store'), [
                'name' => 'Chicken Adobo',
                'description' => 'A Filipino classic',
                'servings' => 4,
                'instructions' => "Marinate the chicken.\nSimmer with soy sauce and vinegar.",
                'tags' => 'Filipino, Pork',
                'ingredients' => [
                    ['name' => 'Chicken', 'quantity' => '1', 'unit' => 'kg', 'notes' => ''],
                    ['name' => 'Soy Sauce', 'quantity' => '50', 'unit' => 'ml', 'notes' => ''],
                ],
            ])
            ->assertRedirect('/recipes');

        $recipe = Recipe::first();
        $this->assertNotNull($recipe);
        $this->assertEquals('Chicken Adobo', $recipe->name);
        $this->assertEquals(['Filipino', 'Pork'], $recipe->tags);
        $this->assertCount(2, $recipe->instructions);
        $this->assertCount(2, $recipe->recipeIngredients);
        $this->assertDatabaseHas('ingredients', ['name' => 'Chicken']);
    }

    public function test_recipe_page_shows_availability_for_authenticated_user()
    {
        $service = app(RecipeService::class);
        $recipe = $service->create([
            'name' => 'Sinigang',
            'servings' => 2,
            'instructions' => "Boil everything.",
            'ingredients' => [
                ['name' => 'Pork Belly', 'quantity' => 1, 'unit' => 'kg'],
                ['name' => 'Bay Leaves', 'quantity' => 3, 'unit' => 'pcs'],
            ],
        ], $this->user);

        $pork = Ingredient::where('name', 'Pork Belly')->first();
        InventoryItem::create([
            'user_id' => $this->user->id,
            'ingredient_id' => $pork->id,
            'quantity' => 2,
            'unit' => 'kg',
        ]);

        $this->actingAs($this->user)
            ->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertSee('Sinigang')
            ->assertSee('Ingredient Availability')
            ->assertSee('1')
            ->assertSee('2');
    }

    public function test_a_recipe_can_be_updated()
    {
        $service = app(RecipeService::class);
        $recipe = $service->create([
            'name' => 'Old Name',
            'servings' => 1,
            'instructions' => "Old step.",
            'ingredients' => [['name' => 'Onion', 'quantity' => 1, 'unit' => 'pcs']],
        ], $this->user);

        $this->actingAs($this->user)
            ->put(route('recipes.update', $recipe), [
                'name' => 'New Name',
                'description' => '',
                'servings' => 2,
                'instructions' => "New step.",
                'tags' => '',
                'ingredients' => [
                    ['name' => 'Onion', 'quantity' => '2', 'unit' => 'pcs'],
                    ['name' => 'Garlic', 'quantity' => '4', 'unit' => 'cloves'],
                ],
            ])
            ->assertRedirect(route('recipes.show', $recipe));

        $recipe->refresh();
        $this->assertEquals('New Name', $recipe->name);
        $this->assertCount(2, $recipe->recipeIngredients);
    }

    public function test_a_recipe_can_be_deleted()
    {
        $service = app(RecipeService::class);
        $recipe = $service->create([
            'name' => 'To Delete',
            'instructions' => "Step.",
            'ingredients' => [['name' => 'Fish', 'quantity' => 1, 'unit' => 'pcs']],
        ], $this->user);

        $this->actingAs($this->user)
            ->delete(route('recipes.destroy', $recipe))
            ->assertRedirect('/recipes');

        $this->assertDatabaseMissing('recipes', ['id' => $recipe->id]);
        $this->assertDatabaseMissing('recipe_ingredients', ['recipe_id' => $recipe->id]);
    }

    public function test_a_user_cannot_view_another_users_recipe()
    {
        $other = \App\Models\User::factory()->create();
        $recipe = Recipe::create(['user_id' => $other->id, 'name' => 'Secret']);

        $this->actingAs($this->user)
            ->get(route('recipes.show', $recipe))
            ->assertForbidden();
    }

    public function test_a_recipe_can_be_created_with_an_image()
    {
        Storage::fake('public');

        $this->actingAs($this->user)
            ->from('/recipes')
            ->post(route('recipes.store'), [
                'name' => 'Adobo',
                'image' => UploadedFile::fake()->image('adobo.jpg', 200, 200),
            ])
            ->assertRedirect('/recipes');

        $recipe = Recipe::first();
        $this->assertNotNull($recipe->image);
        Storage::disk('public')->assertExists($recipe->image);
    }

    public function test_availability_service_round_trip()
    {
        $service = app(RecipeService::class);
        $recipe = $service->create([
            'name' => 'Tortang Talong',
            'instructions' => "Cook.",
            'ingredients' => [['name' => 'Eggplant', 'quantity' => 3, 'unit' => 'pcs']],
        ], $this->user);

        $result = app(RecipeAvailabilityService::class)->summarize($recipe, $this->user);
        $this->assertEquals(1, $result['total']);
        $this->assertEquals('missing', $result['ingredients'][0]['status']);
    }

    public function test_creating_a_recipe_matches_ingredients_case_insensitively_for_availability()
    {
        $garlic = Ingredient::create(['name' => 'Garlic']);
        InventoryItem::create([
            'user_id' => $this->user->id,
            'ingredient_id' => $garlic->id,
            'quantity' => 6,
            'unit' => 'cloves',
        ]);

        $this->actingAs($this->user)
            ->post(route('recipes.store'), [
                'name' => 'Garlic Butter',
                'ingredients' => [
                    ['name' => 'garlic', 'quantity' => '4', 'unit' => 'cloves', 'notes' => 'minced'],
                ],
            ])
            ->assertRedirect('/recipes');

        $this->assertSame(1, Ingredient::count());

        $recipe = Recipe::where('name', 'Garlic Butter')->firstOrFail();
        $summary = app(RecipeAvailabilityService::class)->summarize($recipe, $this->user);

        $this->assertSame(1, $summary['available_count']);
        $this->assertSame('available', $summary['ingredients'][0]['status']);
    }

    public function test_recipe_show_displays_ingredient_notes()
    {
        $recipe = app(RecipeService::class)->create([
            'name' => 'Adobo',
            'ingredients' => [
                ['name' => 'Garlic', 'quantity' => 4, 'unit' => 'cloves', 'notes' => 'crushed finely'],
            ],
        ], $this->user);

        $this->actingAs($this->user)
            ->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertSee('crushed finely');
    }

    public function test_recipe_create_and_edit_render_ingredient_suggestions_datalist()
    {
        Ingredient::create(['name' => 'Calamansi']);

        $recipe = app(RecipeService::class)->create([
            'name' => 'Bistek',
            'ingredients' => [
                ['name' => 'Calamansi', 'quantity' => 3, 'unit' => 'pcs'],
            ],
        ], $this->user);

        $this->actingAs($this->user)
            ->get(route('recipes.create'))
            ->assertOk()
            ->assertSee('<datalist id="ingredient-suggestions">', false)
            ->assertSee('<option value="Calamansi">', false);

        $this->actingAs($this->user)
            ->get(route('recipes.edit', $recipe))
            ->assertOk()
            ->assertSee('<datalist id="ingredient-suggestions">', false)
            ->assertSee('<option value="Calamansi">', false);
    }

    public function test_recipe_source_name_and_url_persist_and_render_across_views()
    {
        $this->actingAs($this->user)
            ->post(route('recipes.store'), [
                'name' => 'Sinigang na Baboy',
                'source_name' => "Mom's Version",
                'source_url' => 'https://example.com/sinigang-mom',
                'ingredients' => [
                    ['name' => 'Pork Belly', 'quantity' => '1', 'unit' => 'kg'],
                ],
            ])
            ->assertRedirect('/recipes');

        $recipe = Recipe::where('name', 'Sinigang na Baboy')->firstOrFail();
        $this->assertSame("Mom's Version", $recipe->source_name);
        $this->assertSame('https://example.com/sinigang-mom', $recipe->source_url);

        $this->actingAs($this->user)
            ->put(route('recipes.update', $recipe), [
                'name' => 'Sinigang na Baboy',
                'source_name' => 'Gabi Version',
                'source_url' => 'https://example.com/sinigang-gabi',
                'ingredients' => [
                    ['name' => 'Pork Belly', 'quantity' => '1', 'unit' => 'kg'],
                ],
            ])
            ->assertRedirect(route('recipes.show', $recipe));

        $recipe->refresh();
        $this->assertSame('Gabi Version', $recipe->source_name);
        $this->assertSame('https://example.com/sinigang-gabi', $recipe->source_url);

        $this->actingAs($this->user)
            ->get(route('recipes.index'))
            ->assertOk()
            ->assertSee('Gabi Version');

        $this->actingAs($this->user)
            ->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertSee('Gabi Version')
            ->assertSee('https://example.com/sinigang-gabi')
            ->assertSee('Original recipe');

        $this->actingAs($this->user)
            ->post(route('meal-plan.store'), [
                'recipe_id' => $recipe->id,
                'meal_date' => today()->format('Y-m-d'),
                'meal_type' => 'lunch',
            ]);

        $this->actingAs($this->user)
            ->get(route('meal-plan.index'))
            ->assertOk()
            ->assertSee('Gabi Version');
    }
}
