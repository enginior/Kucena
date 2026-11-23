<?php

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\User;
use App\Services\RecipeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteRecipeTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_a_recipe_can_be_marked_as_a_favorite_and_unmarked()
    {
        $recipe = $this->recipe(['name' => 'Chicken Adobo']);

        $this->actingAs($this->user)
            ->post(route('recipes.favorite', $recipe))
            ->assertRedirect();

        $this->assertTrue($recipe->fresh()->is_favorite);

        $this->actingAs($this->user)
            ->post(route('recipes.favorite', $recipe))
            ->assertRedirect();

        $this->assertFalse($recipe->fresh()->is_favorite);
    }

    public function test_the_favorites_filter_only_lists_favorites()
    {
        $favorite = $this->recipe(['name' => 'Sinigang na Baboy']);
        $favorite->update(['is_favorite' => true]);
        $this->recipe(['name' => 'Pancit Canton']);

        $this->actingAs($this->user)
            ->get(route('recipes.index', ['filter' => 'favorites']))
            ->assertOk()
            ->assertSee($favorite->name)
            ->assertDontSee('Pancit Canton');
    }

    public function test_the_recipes_page_shows_a_favorite_toggle()
    {
        $recipe = $this->recipe(['name' => 'Adobo']);

        $this->actingAs($this->user)
            ->get(route('recipes.index'))
            ->assertOk()
            ->assertSee('★ Favorites')
            ->assertSee(route('recipes.favorite', $recipe), false);
    }

    public function test_the_recipe_page_reflects_the_favorite_state()
    {
        $recipe = $this->recipe(['name' => 'Adobo']);
        $recipe->update(['is_favorite' => true]);

        $this->actingAs($this->user)
            ->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertSee('Favorited');
    }

    public function test_a_user_cannot_favorite_another_users_recipe()
    {
        $other = User::factory()->create();
        $recipe = app(RecipeService::class)->create(['name' => 'Not Yours'], $other);

        $this->actingAs($this->user)
            ->post(route('recipes.favorite', $recipe))
            ->assertForbidden();

        $this->assertFalse($recipe->fresh()->is_favorite);
    }

    public function test_favorites_are_per_recipe_not_global()
    {
        $other = User::factory()->create();
        $mine = $this->recipe(['name' => 'Mine']);
        $theirs = app(RecipeService::class)->create(['name' => 'Theirs'], $other);
        $theirs->update(['is_favorite' => true]);

        $this->actingAs($this->user)
            ->get(route('recipes.index', ['filter' => 'favorites']))
            ->assertOk()
            ->assertDontSee($mine->name)
            ->assertDontSee($theirs->name);
    }

    /**
     * Create a recipe owned by the current user.
     */
    protected function recipe(array $data): Recipe
    {
        return app(RecipeService::class)->create($data, $this->user);
    }
}
