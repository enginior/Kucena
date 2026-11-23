<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageRenderTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_inventory_hub_renders()
    {
        InventoryItem::create([
            'user_id' => $this->user->id,
            'ingredient_id' => Ingredient::create(['name' => 'Chicken'])->id,
            'quantity' => 1,
            'unit' => 'kg',
        ]);

        $this->actingAs($this->user)->get(route('inventory.index'))->assertOk();
    }

    public function test_inventory_hub_renders_item_with_image()
    {
        InventoryItem::create([
            'user_id' => $this->user->id,
            'ingredient_id' => Ingredient::create(['name' => 'Tomato'])->id,
            'quantity' => 3,
            'unit' => 'pcs',
            'image' => 'inventory/tomato.jpg',
        ]);

        $this->actingAs($this->user)
            ->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('storage/inventory/thumb-tomato.webp');
    }

    public function test_ingredients_page_renders()
    {
        $this->actingAs($this->user)->get(route('inventory.ingredients.index'))->assertOk();
    }

    public function test_products_page_renders()
    {
        $this->actingAs($this->user)->get(route('inventory.products.index'))->assertOk();
    }

    public function test_settings_page_renders()
    {
        Category::create(['name' => 'Vegetables']);

        $this->actingAs($this->user)->get(route('settings.index'))->assertOk()->assertSee('Categories');
    }
}
