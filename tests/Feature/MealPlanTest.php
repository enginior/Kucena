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
}
