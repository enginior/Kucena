<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class DemoDataSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $user = User::where('email', 'test@example.com')->first()
            ?? User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $cat = fn ($name) => Category::firstOrCreate(['name' => $name]);

        $veg = $cat('Vegetables');
        $meat = $cat('Meat');
        $cond = $cat('Condiments & Sauces');
        $dry = $cat('Packaged Products');
        $fruit = $cat('Fruits');

        // Fresh ingredients
        $tomato = Ingredient::firstOrCreate(['name' => 'Tomato'], ['category_id' => $veg->id, 'unit' => 'pcs']);
        $garlic = Ingredient::firstOrCreate(['name' => 'Garlic'], ['category_id' => $veg->id, 'unit' => 'cloves']);
        $onion = Ingredient::firstOrCreate(['name' => 'Onion'], ['category_id' => $veg->id, 'unit' => 'pcs']);
        $chicken = Ingredient::firstOrCreate(['name' => 'Chicken'], ['category_id' => $meat->id, 'unit' => 'kg']);
        $soy = Ingredient::firstOrCreate(['name' => 'Soy Sauce'], ['category_id' => $cond->id, 'unit' => 'ml']);
        $vinegar = Ingredient::firstOrCreate(['name' => 'Vinegar'], ['category_id' => $cond->id, 'unit' => 'ml']);
        $banana = Ingredient::firstOrCreate(['name' => 'Saba Banana'], ['category_id' => $fruit->id, 'unit' => 'pcs']);

        // Branded products mapped to ingredients
        $silverSwan = Product::firstOrCreate(
            ['name' => 'Silver Swan Soy Sauce', 'brand' => 'Silver Swan'],
            ['ingredient_id' => $soy->id, 'category_id' => $cond->id, 'package_size' => '320 ml']
        );
        $datuPuti = Product::firstOrCreate(
            ['name' => 'Datu Puti Vinegar', 'brand' => 'Datu Puti'],
            ['ingredient_id' => $vinegar->id, 'category_id' => $cond->id, 'package_size' => '200 ml']
        );
        Product::firstOrCreate(
            ['name' => 'UFC Banana Ketchup', 'brand' => 'UFC'],
            ['ingredient_id' => Ingredient::firstOrCreate(['name' => 'Banana Ketchup'])->id, 'category_id' => $dry->id, 'package_size' => '320 g']
        );

        // Inventory entries
        $inventory = [
            [$chicken, 1.5, 'kg', null],
            [$tomato, 5, 'pcs', now()->addDays(5)],
            [$garlic, 8, 'cloves', null],
            [$onion, 3, 'pcs', now()->addDays(10)],
            [$soy, 320, 'ml', null],
            [$vinegar, 200, 'ml', null],
            [$banana, 6, 'pcs', now()->addDays(3)],
        ];

        foreach ($inventory as [$ing, $qty, $unit, $exp]) {
            InventoryItem::updateOrCreate(
                ['user_id' => $user->id, 'ingredient_id' => $ing->id],
                ['quantity' => $qty, 'unit' => $unit, 'expiration_date' => $exp]
            );
        }

        // A product-based inventory entry
        InventoryItem::updateOrCreate(
            ['user_id' => $user->id, 'product_id' => $silverSwan->id],
            ['quantity' => 1, 'unit' => 'bottle']
        );

        $adobo = $this->seedRecipe($user, 'Chicken Adobo', 4, [
            ['name' => 'Chicken', 'quantity' => 1, 'unit' => 'kg'],
            ['name' => 'Soy Sauce', 'quantity' => 60, 'unit' => 'ml'],
            ['name' => 'Vinegar', 'quantity' => 45, 'unit' => 'ml'],
            ['name' => 'Garlic', 'quantity' => 6, 'unit' => 'cloves'],
            ['name' => 'Onion', 'quantity' => 1, 'unit' => 'pcs'],
            ['name' => 'Bay Leaves', 'quantity' => 3, 'unit' => 'pcs'],
        ], [
            'Saute garlic and onion in a pot until fragrant.',
            'Add the chicken and sear until lightly browned on all sides.',
            'Pour in soy sauce, vinegar, and add bay leaves.',
            'Simmer for 30 minutes until the chicken is tender and the sauce has reduced.',
        ], ['Filipino', 'Pork', 'Lunch']);

        $sinigang = $this->seedRecipe($user, 'Sinigang na Baboy', 4, [
            ['name' => 'Pork Belly', 'quantity' => 1, 'unit' => 'kg'],
            ['name' => 'Tomato', 'quantity' => 2, 'unit' => 'pcs'],
            ['name' => 'Onion', 'quantity' => 1, 'unit' => 'pcs'],
            ['name' => 'Pechay', 'quantity' => 1, 'unit' => 'bundle'],
        ], [
            'Boil the pork belly in water until tender.',
            'Add the tomatoes and onion, simmer to release flavor.',
            'Add the pechay and cook until just wilted.',
            'Season to taste and serve hot with rice.',
        ], ['Filipino', 'Soup', 'Dinner']);

        $monday = now()->startOfWeek(\Carbon\Carbon::MONDAY);
        $plans = [
            [$monday->copy()->addDays(0), 'breakfast', $adobo],
            [$monday->copy()->addDays(1), 'lunch', $sinigang],
            [$monday->copy()->addDays(2), 'dinner', $adobo],
            [$monday->copy()->addDays(3), 'lunch', $sinigang],
        ];
        foreach ($plans as [$date, $type, $recipe]) {
            \App\Models\MealPlan::firstOrCreate([
                'user_id' => $user->id,
                'meal_date' => $date->toDateString(),
                'meal_type' => $type,
            ], [
                'recipe_id' => $recipe->id,
            ]);
        }

        $this->command?->info("Demo data seeded for {$user->email}");
    }

    private function seedRecipe(User $user, string $name, int $servings, array $ingredients, array $instructions, array $tags)
    {
        $recipe = \App\Models\Recipe::create([
            'user_id' => $user->id,
            'name' => $name,
            'servings' => $servings,
            'instructions' => $instructions,
            'tags' => $tags,
        ]);

        foreach ($ingredients as ['name' => $ingName, 'quantity' => $qty, 'unit' => $unit]) {
            $ingredient = Ingredient::firstOrCreate(['name' => $ingName]);
            $recipe->recipeIngredients()->create([
                'ingredient_id' => $ingredient->id,
                'quantity' => $qty,
                'unit' => $unit,
            ]);
        }

        return $recipe;
    }
}
