<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpiringSoonTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_items_inside_the_window_are_listed(): void
    {
        $this->stock('Tomato', now()->addDays(3)->toDateString());
        $this->stock('Onion', now()->addDays(20)->toDateString());

        $this->actingAs($this->user)
            ->get(route('inventory.expiring'))
            ->assertOk()
            ->assertSee('Tomato')
            ->assertDontSee('Onion');
    }

    public function test_expired_items_are_listed(): void
    {
        $this->stock('Old Milk', now()->subDays(2)->toDateString());

        $this->actingAs($this->user)
            ->get(route('inventory.expiring'))
            ->assertOk()
            ->assertSee('Old Milk')
            ->assertSee('Expired');
    }

    public function test_the_window_can_be_widened(): void
    {
        $this->stock('Onion', now()->addDays(20)->toDateString());

        $this->actingAs($this->user)
            ->get(route('inventory.expiring', ['days' => 30]))
            ->assertOk()
            ->assertSee('Onion');
    }

    public function test_items_without_stock_or_expiry_are_excluded(): void
    {
        $this->stock('Empty Jar', now()->addDays(2)->toDateString(), 0);
        $this->stock('No Expiry', null, 5);

        $this->actingAs($this->user)
            ->get(route('inventory.expiring'))
            ->assertOk()
            ->assertDontSee('Empty Jar')
            ->assertDontSee('No Expiry');
    }

    public function test_inventory_page_shows_an_expiring_banner(): void
    {
        $this->stock('Tomato', now()->addDays(2)->toDateString());

        $this->actingAs($this->user)
            ->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('expiring within 7 days');
    }

    /**
     * Put stock in the inventory for the current user.
     */
    protected function stock(string $ingredient, ?string $expiration, float $quantity = 1): InventoryItem
    {
        $ingredient = Ingredient::firstOrCreate(['name' => $ingredient]);

        return app(InventoryService::class)->add([
            'type' => 'ingredient',
            'ingredient_id' => $ingredient->id,
            'quantity' => $quantity,
            'unit' => 'pcs',
            'expiration_date' => $expiration,
        ], $this->user);
    }
}
