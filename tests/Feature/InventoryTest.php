<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_a_fresh_ingredient_can_be_added_to_inventory()
    {
        $service = app(InventoryService::class);

        $item = $service->add([
            'type' => 'ingredient',
            'name' => 'Tomato',
            'quantity' => 5,
            'unit' => 'pcs',
        ], $this->user);

        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'user_id' => $this->user->id,
            'ingredient_id' => $item->ingredient_id,
            'quantity' => 5,
            'unit' => 'pcs',
        ]);

        $this->assertDatabaseHas('ingredients', ['name' => 'Tomato']);
        $this->assertNull($item->product_id);
    }

    public function test_adding_an_ingredient_that_already_exists_reuses_it()
    {
        $service = app(InventoryService::class);
        $existing = Ingredient::create(['name' => 'Garlic']);

        $service->add(['type' => 'ingredient', 'name' => 'Garlic', 'quantity' => 6, 'unit' => 'cloves'], $this->user);

        $this->assertEquals(1, Ingredient::where('name', 'Garlic')->count());
        $this->assertEquals(1, $existing->inventoryItems()->where('user_id', $this->user->id)->count());
    }

    public function test_a_packaged_product_creates_a_product_and_maps_it_to_an_ingredient()
    {
        $service = app(InventoryService::class);

        $item = $service->add([
            'type' => 'product',
            'product_name' => 'Silver Swan Soy Sauce',
            'brand' => 'Silver Swan',
            'name' => 'Soy Sauce',
            'quantity' => 1,
            'unit' => 'bottle',
        ], $this->user);

        $this->assertNotNull($item->product_id);
        $this->assertNull($item->ingredient_id);

        $product = Product::find($item->product_id);
        $this->assertNotNull($product->ingredient);
        $this->assertEquals('Soy Sauce', $product->ingredient->name);
    }

    public function test_inventory_quantity_can_be_updated()
    {
        $service = app(InventoryService::class);
        $item = $service->add(['type' => 'ingredient', 'name' => 'Onion', 'quantity' => 2, 'unit' => 'pcs'], $this->user);

        $service->update($item, [
            'type' => 'ingredient',
            'name' => 'Onion',
            'quantity' => 8,
            'unit' => 'pcs',
        ]);

        $this->assertEquals(8, $item->fresh()->quantity);
    }

    public function test_an_inventory_item_can_be_removed()
    {
        $service = app(InventoryService::class);
        $item = $service->add(['type' => 'ingredient', 'name' => 'Pechay', 'quantity' => 1, 'unit' => 'bundle'], $this->user);

        $service->remove($item);

        $this->assertDatabaseMissing('inventory_items', ['id' => $item->id]);
    }

    public function test_available_ingredients_aggregates_quantity_across_items()
    {
        $category = Category::create(['name' => 'Vegetables']);
        $ingredient = Ingredient::create(['name' => 'Tomato', 'category_id' => $category->id]);

        InventoryItem::create([
            'user_id' => $this->user->id,
            'ingredient_id' => $ingredient->id,
            'quantity' => 3,
            'unit' => 'pcs',
        ]);
        InventoryItem::create([
            'user_id' => $this->user->id,
            'ingredient_id' => $ingredient->id,
            'quantity' => 2,
            'unit' => 'pcs',
        ]);

        $service = app(InventoryService::class);
        $available = $service->availableIngredients($this->user);

        $matched = $available->firstWhere('id', $ingredient->id);
        $this->assertEquals(5, $matched->available_quantity);
    }

    public function test_product_inventory_is_attributed_to_its_ingredient_in_aggregation()
    {
        $ingredient = Ingredient::create(['name' => 'Soy Sauce', 'unit' => 'ml']);
        $product = Product::create(['name' => 'Silver Swan Soy Sauce', 'brand' => 'Silver Swan', 'ingredient_id' => $ingredient->id]);

        InventoryItem::create([
            'user_id' => $this->user->id,
            'product_id' => $product->id,
            'quantity' => 300,
            'unit' => 'ml',
        ]);

        $service = app(InventoryService::class);
        $available = $service->availableIngredients($this->user);

        $matched = $available->firstWhere('id', $ingredient->id);
        $this->assertEquals(300, $matched->available_quantity);
    }

    public function test_inventory_page_lists_items_for_the_authenticated_user()
    {
        $this->actingAs($this->user);

        $service = app(InventoryService::class);
        $service->add(['type' => 'ingredient', 'name' => 'Chicken', 'quantity' => 1, 'unit' => 'kg'], $this->user);

        $this->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('Chicken')
            ->assertSee('Add Item');
    }

    public function test_a_user_cannot_edit_another_users_inventory_item()
    {
        $other = User::factory()->create();
        $item = InventoryItem::create([
            'user_id' => $other->id,
            'ingredient_id' => Ingredient::create(['name' => 'Fish'])->id,
            'quantity' => 1,
            'unit' => 'pcs',
        ]);

        $this->actingAs($this->user)
            ->get(route('inventory.edit', $item))
            ->assertForbidden();
    }

    public function test_an_inventory_item_can_be_stored_with_an_image_upload()
    {
        Storage::fake('public');

        $ingredient = Ingredient::create(['name' => 'Tomato']);

        $this->actingAs($this->user)
            ->from('/inventory')
            ->post(route('inventory.store'), [
                'type' => 'ingredient',
                'ingredient_id' => $ingredient->id,
                'quantity' => 5,
                'unit' => 'pcs',
                'image' => UploadedFile::fake()->image('tomato.jpg', 100, 100),
            ])
            ->assertRedirect('/inventory');

        $item = InventoryItem::first();
        $this->assertNotNull($item);
        $this->assertNotNull($item->image);
        Storage::disk('public')->assertExists($item->image);
    }

    public function test_invalid_image_upload_is_rejected()
    {
        $ingredient = Ingredient::create(['name' => 'Tomato']);

        $this->actingAs($this->user)
            ->post(route('inventory.store'), [
                'type' => 'ingredient',
                'ingredient_id' => $ingredient->id,
                'quantity' => 1,
                'unit' => 'pcs',
                'image' => UploadedFile::fake()->create('notes.txt', 100),
            ])
            ->assertSessionHasErrors('image');

        $this->assertDatabaseMissing('inventory_items', ['ingredient_id' => $ingredient->id]);
    }

    public function test_store_requires_an_existing_database_ingredient()
    {
        $this->actingAs($this->user)
            ->from('/inventory')
            ->post(route('inventory.store'), [
                'type' => 'ingredient',
                'name' => 'Not In Database',
                'quantity' => 1,
                'unit' => 'pcs',
            ])
            ->assertSessionHasErrors('ingredient_id');

        $this->assertDatabaseMissing('inventory_items', ['quantity' => 1, 'unit' => 'pcs']);
        $this->assertDatabaseMissing('ingredients', ['name' => 'Not In Database']);
    }

    public function test_item_image_is_deleted_when_item_is_removed()
    {
        Storage::fake('public');

        $service = app(InventoryService::class);
        $item = $service->add([
            'type' => 'ingredient',
            'name' => 'Chicken',
            'quantity' => 1,
            'unit' => 'kg',
            'image' => UploadedFile::fake()->image('chicken.jpg'),
        ], $this->user);

        $path = $item->image;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);

        $service->remove($item);

        Storage::disk('public')->assertMissing($path);
    }
}
