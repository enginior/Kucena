<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class DefaultCategoriesSeeder extends Seeder
{
    use WithoutModelEvents;

    private array $categories = [
        'Vegetables',
        'Fruits',
        'Meat',
        'Seafood',
        'Eggs & Dairy',
        'Rice & Grains',
        'Noodles & Pasta',
        'Condiments & Sauces',
        'Herbs & Spices',
        'Canned & Preserved',
        'Bakery',
        'Drinks',
        'Snacks',
        'Packaged Products',
        'Frozen Foods',
        'Household',
    ];

    public function run(): void
    {
        foreach ($this->categories as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}
