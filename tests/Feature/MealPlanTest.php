<?php

namespace Tests\Feature;

use App\Models\MealPlan;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MealPlanTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function recipe(string $name = 'Adobo'): Recipe
    {
        return Recipe::create([
            'user_id' => $this->user->id,
            'name' => $name,
            'servings' => 2,
            'instructions' => ['Step.'],
        ]);
    }

    public function test_a_recipe_can_be_assigned_to_a_meal_slot()
    {
        $recipe = $this->recipe();

        $this->actingAs($this->user)
            ->from('/')
            ->post(route('meal-plan.store'), [
                'recipe_id' => $recipe->id,
                'meal_date' => '2026-08-24',
                'meal_type' => 'dinner',
            ])
            ->assertRedirect('/');

        $this->assertDatabaseHas('meal_plans', [
            'user_id' => $this->user->id,
            'recipe_id' => $recipe->id,
            'meal_date' => '2026-08-24 00:00:00',
            'meal_type' => 'dinner',
        ]);
    }

    public function test_assigning_a_recipe_to_an_occupied_slot_replaces_it()
    {
        $first = $this->recipe('Lunch A');
        $second = $this->recipe('Lunch B');

        $this->actingAs($this->user)->post(route('meal-plan.store'), [
            'recipe_id' => $first->id,
            'meal_date' => '2026-08-24',
            'meal_type' => 'lunch',
        ]);

        $this->actingAs($this->user)->post(route('meal-plan.store'), [
            'recipe_id' => $second->id,
            'meal_date' => '2026-08-24',
            'meal_type' => 'lunch',
        ]);

        $this->assertSame(1, MealPlan::whereDate('meal_date', '2026-08-24')->where('meal_type', 'lunch')->count());
        $this->assertEquals($second->id, MealPlan::whereDate('meal_date', '2026-08-24')->where('meal_type', 'lunch')->value('recipe_id'));
    }

    public function test_a_planned_meal_can_be_removed()
    {
        $recipe = $this->recipe();
        $plan = MealPlan::create([
            'user_id' => $this->user->id,
            'recipe_id' => $recipe->id,
            'meal_date' => '2026-08-24',
            'meal_type' => 'breakfast',
        ]);

        $this->actingAs($this->user)
            ->from('/')
            ->delete(route('meal-plan.destroy', $plan))
            ->assertRedirect('/');

        $this->assertDatabaseMissing('meal_plans', ['id' => $plan->id]);
    }

    public function test_a_user_cannot_remove_another_users_meal()
    {
        $other = User::factory()->create();
        $recipe = Recipe::create(['user_id' => $other->id, 'name' => 'Secret']);
        $plan = MealPlan::create([
            'user_id' => $other->id,
            'recipe_id' => $recipe->id,
            'meal_date' => '2026-08-24',
            'meal_type' => 'dinner',
        ]);

        $this->actingAs($this->user)
            ->delete(route('meal-plan.destroy', $plan))
            ->assertForbidden();

        $this->assertDatabaseHas('meal_plans', ['id' => $plan->id]);
    }

    public function test_index_shows_meals_for_the_requested_week()
    {
        $recipe = $this->recipe();
        MealPlan::create([
            'user_id' => $this->user->id,
            'recipe_id' => $recipe->id,
            'meal_date' => '2026-08-28',
            'meal_type' => 'dinner',
        ]);

        $this->actingAs($this->user)
            ->get(route('meal-plan.index', ['week' => '2026-08-27']))
            ->assertOk()
            ->assertSee('Adobo')
            ->assertSee('Aug 24');
    }

    public function test_meal_plan_availability_is_scoped_to_authenticated_user()
    {
        $other = User::factory()->create();
        $garlic = \App\Models\Ingredient::create(['name' => 'Garlic']);

        \App\Models\InventoryItem::create([
            'user_id' => $other->id,
            'ingredient_id' => $garlic->id,
            'quantity' => 10,
            'unit' => 'cloves',
        ]);

        $recipe = $this->recipe('Garlic Rice');
        $recipe->recipeIngredients()->create([
            'ingredient_id' => $garlic->id,
            'quantity' => 4,
            'unit' => 'cloves',
        ]);

        $this->actingAs($this->user)
            ->get(route('meal-plan.index'))
            ->assertOk()
            ->assertViewHas('availability', function (array $availability) use ($recipe) {
                return ($availability[$recipe->id]['available_count'] ?? null) === 0
                    && ($availability[$recipe->id]['total'] ?? null) === 1
                    && ($availability[$recipe->id]['ready'] ?? null) === false;
            });
    }

    public function test_empty_recipe_is_not_marked_ready_on_meal_plan()
    {
        $empty = $this->recipe('Empty Recipe');

        $this->actingAs($this->user)
            ->get(route('meal-plan.index'))
            ->assertOk()
            ->assertViewHas('availability', function (array $availability) use ($empty) {
                return ($availability[$empty->id]['total'] ?? null) === 0
                    && ($availability[$empty->id]['ready'] ?? null) === false;
            });
    }

    public function test_malformed_week_query_falls_back_to_current_week()
    {
        $expectedStart = today()->startOfWeek(\Carbon\Carbon::MONDAY)->format('M j');

        $this->actingAs($this->user)
            ->get(route('meal-plan.index', ['week' => 'not-a-date']))
            ->assertOk()
            ->assertSee('This Week')
            ->assertSee($expectedStart);
    }

    public function test_meal_plan_uses_responsive_grid_and_searchable_picker()
    {
        $this->recipe('Sinigang');

        $this->actingAs($this->user)
            ->get(route('meal-plan.index'))
            ->assertOk()
            ->assertSee('lg:grid-cols-7', false)
            ->assertDontSee('min-w-[1100px]', false)
            ->assertSee('x-model="picker.query"', false);
    }

    public function test_snack_slot_can_be_assigned_and_cooked_from_meal_plan()
    {
        $turon = $this->recipe('Turon');
        $banana = \App\Models\Ingredient::create(['name' => 'Saba Banana']);
        $turon->recipeIngredients()->create([
            'ingredient_id' => $banana->id,
            'quantity' => 2,
            'unit' => 'pcs',
        ]);

        $stock = \App\Models\InventoryItem::create([
            'user_id' => $this->user->id,
            'ingredient_id' => $banana->id,
            'quantity' => 5,
            'unit' => 'pcs',
        ]);

        $monday = today()->startOfWeek(\Carbon\Carbon::MONDAY)->toDateString();

        $this->actingAs($this->user)
            ->from('/')
            ->post(route('meal-plan.store'), [
                'recipe_id' => $turon->id,
                'meal_date' => $monday,
                'meal_type' => 'snack',
            ])
            ->assertRedirect('/');

        $this->assertDatabaseHas('meal_plans', [
            'user_id' => $this->user->id,
            'recipe_id' => $turon->id,
            'meal_type' => 'snack',
        ]);

        $this->actingAs($this->user)
            ->get(route('meal-plan.index'))
            ->assertOk()
            ->assertSee('Turon')
            ->assertSee('cook-plan-');

        $this->actingAs($this->user)
            ->from('/')
            ->post(route('recipes.cook', $turon), [
                'deduct' => '1',
                'redirect_back' => '1',
            ])
            ->assertRedirect('/');

        $this->assertEqualsWithDelta(3.0, (float) $stock->fresh()->quantity, 0.001);
        $this->assertDatabaseCount('cooked_entries', 1);
    }

    public function test_meal_plan_aggregates_weekly_missing_ingredients_across_repeated_recipes()
    {
        $adobo = $this->recipe('Chicken Adobo');
        $chicken = \App\Models\Ingredient::create(['name' => 'Chicken']);
        $bay = \App\Models\Ingredient::create(['name' => 'Bay Leaves']);

        $adobo->recipeIngredients()->create(['ingredient_id' => $chicken->id, 'quantity' => 1, 'unit' => 'kg']);
        $adobo->recipeIngredients()->create(['ingredient_id' => $bay->id, 'quantity' => 3, 'unit' => 'pcs']);

        \App\Models\InventoryItem::create([
            'user_id' => $this->user->id,
            'ingredient_id' => $chicken->id,
            'quantity' => 1.5,
            'unit' => 'kg',
        ]);

        $monday = today()->startOfWeek(\Carbon\Carbon::MONDAY);

        MealPlan::create([
            'user_id' => $this->user->id,
            'recipe_id' => $adobo->id,
            'meal_date' => $monday->toDateString(),
            'meal_type' => 'lunch',
        ]);
        MealPlan::create([
            'user_id' => $this->user->id,
            'recipe_id' => $adobo->id,
            'meal_date' => $monday->copy()->addDay()->toDateString(),
            'meal_type' => 'dinner',
        ]);

        $this->actingAs($this->user)
            ->get(route('meal-plan.index'))
            ->assertOk()
            ->assertSee("Missing for This Week's Meals", false)
            ->assertSee('Short 0.5 kg')
            ->assertSee('Need 6 pcs')
            ->assertViewHas('weeklyMissing', function (array $missing) {
                $byName = collect($missing)->keyBy('name');

                return ($byName['Bay Leaves']['status'] ?? null) === 'missing'
                    && ($byName['Bay Leaves']['missing'] ?? null) === 6.0
                    && ($byName['Chicken']['status'] ?? null) === 'insufficient'
                    && ($byName['Chicken']['missing'] ?? null) === 0.5;
            });
    }
}
