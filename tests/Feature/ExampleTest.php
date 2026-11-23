<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Guests are redirected to login when visiting the root, which is the Meal Plan.
     */
    public function test_guests_are_redirected_from_the_meal_plan_route(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    /**
     * Authenticated users can access the default Meal Plan landing page.
     */
    public function test_authenticated_user_can_access_the_meal_plan_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertSee('Meal Plan');
    }
}
