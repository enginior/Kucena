<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_ingredient_library_lists_and_adds_ingredients()
    {
        $this->actingAs($this->user);

        $this->get(route('inventory.ingredients.index'))->assertOk()->assertSee('Ingredients');

        $this->post(route('inventory.ingredients.store'), ['name' => 'Bay Leaves'])
            ->assertRedirect();

        $this->assertDatabaseHas('ingredients', ['name' => 'Bay Leaves']);
    }

    public function test_ingredient_can_be_updated_and_deleted()
    {
        $ingredient = Ingredient::create(['name' => 'Pepper']);

        $this->actingAs($this->user)
            ->put(route('inventory.ingredients.update', $ingredient), ['name' => 'Black Pepper'])
            ->assertRedirect();

        $this->assertDatabaseHas('ingredients', ['name' => 'Black Pepper']);

        $this->delete(route('inventory.ingredients.destroy', $ingredient))->assertRedirect();
        $this->assertDatabaseMissing('ingredients', ['id' => $ingredient->id]);
    }

    public function test_product_library_stores_a_product_linked_to_an_ingredient()
    {
        $ingredient = Ingredient::create(['name' => 'Vinegar']);

        $this->actingAs($this->user)
            ->post(route('inventory.products.store'), [
                'name' => 'Datu Puti Vinegar',
                'brand' => 'Datu Puti',
                'barcode' => '123456789',
                'ingredient_id' => $ingredient->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'name' => 'Datu Puti Vinegar',
            'brand' => 'Datu Puti',
            'ingredient_id' => $ingredient->id,
        ]);
    }

    public function test_custom_category_can_be_created_via_settings()
    {
        $this->actingAs($this->user)
            ->post(route('settings.categories.store'), ['name' => 'Root Crops'])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', ['name' => 'Root Crops']);
    }

    public function test_default_categories_are_seeded()
    {
        $this->seed();

        $this->assertTrue(Category::where('name', 'Vegetables')->exists());
        $this->assertTrue(Category::where('name', 'Condiments & Sauces')->exists());
        $this->assertEquals(16, Category::count());
    }

    public function test_category_can_be_renamed_and_deleted()
    {
        $category = Category::create(['name' => 'Fruits']);

        $this->actingAs($this->user)
            ->put(route('settings.categories.update', $category), ['name' => 'Fruits & Veg'])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Fruits & Veg']);

        $this->delete(route('settings.categories.destroy', $category))->assertRedirect();
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_products_index_searches_by_brand_and_barcode()
    {
        Product::create([
            'name' => 'Soy Sauce Bottle',
            'brand' => 'Silver Swan',
            'barcode' => '4800011223344',
        ]);
        Product::create([
            'name' => 'Cane Vinegar',
            'brand' => 'Datu Puti',
            'barcode' => '4800099887766',
        ]);

        $this->actingAs($this->user)
            ->get(route('inventory.products.index', ['q' => 'Silver Swan']))
            ->assertOk()
            ->assertSee('Soy Sauce Bottle')
            ->assertDontSee('Cane Vinegar');

        $this->actingAs($this->user)
            ->get(route('inventory.products.index', ['q' => '4800099887766']))
            ->assertOk()
            ->assertSee('Cane Vinegar')
            ->assertDontSee('Soy Sauce Bottle');
    }

    public function test_category_supports_optional_parent_and_rejects_self_parenting()
    {
        $produce = Category::create(['name' => 'Vegetables']);

        $this->actingAs($this->user)
            ->post(route('settings.categories.store'), [
                'name' => 'Leafy Greens',
                'parent_id' => $produce->id,
            ])
            ->assertRedirect();

        $leafy = Category::where('name', 'Leafy Greens')->firstOrFail();
        $this->assertSame($produce->id, $leafy->parent_id);

        $this->actingAs($this->user)
            ->put(route('settings.categories.update', $leafy), [
                'name' => 'Leafy Greens',
                'parent_id' => $leafy->id,
            ])
            ->assertSessionHasErrors('parent_id');

        $this->actingAs($this->user)
            ->put(route('settings.categories.update', $leafy), [
                'name' => 'Leafy Greens',
                'parent_id' => '',
            ])
            ->assertRedirect(route('settings.index'));

        $this->assertNull($leafy->fresh()->parent_id);
    }
}
