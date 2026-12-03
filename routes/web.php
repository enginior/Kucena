<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CookedController;
use App\Http\Controllers\IngredientController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MealPlanController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\RecipeImportController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MealPlanController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('meal-plan.index');

Route::middleware('auth')->group(function () {
    // Meal Plan
    Route::post('/meal-plan', [MealPlanController::class, 'store'])->name('meal-plan.store');
    Route::delete('/meal-plan/{plan}', [MealPlanController::class, 'destroy'])->name('meal-plan.destroy');

    // Inventory
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::get('/inventory/expiring', [InventoryController::class, 'expiring'])->name('inventory.expiring');
    Route::get('/inventory/history', [InventoryController::class, 'history'])->name('inventory.history');
    Route::get('/inventory/{item}/edit', [InventoryController::class, 'edit'])->name('inventory.edit');
    Route::put('/inventory/{item}', [InventoryController::class, 'update'])->name('inventory.update');
    Route::patch('/inventory/{item}/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust');
    Route::delete('/inventory/{item}', [InventoryController::class, 'destroy'])->name('inventory.destroy');

    // Ingredient library
    Route::get('/inventory/ingredients', [IngredientController::class, 'index'])->name('inventory.ingredients.index');
    Route::post('/inventory/ingredients', [IngredientController::class, 'store'])->name('inventory.ingredients.store');
    Route::put('/inventory/ingredients/{ingredient}', [IngredientController::class, 'update'])->name('inventory.ingredients.update');
    Route::delete('/inventory/ingredients/{ingredient}', [IngredientController::class, 'destroy'])->name('inventory.ingredients.destroy');

    // Product library
    Route::get('/inventory/products', [ProductController::class, 'index'])->name('inventory.products.index');
    Route::post('/inventory/products', [ProductController::class, 'store'])->name('inventory.products.store');
    Route::put('/inventory/products/{product}', [ProductController::class, 'update'])->name('inventory.products.update');
    Route::delete('/inventory/products/{product}', [ProductController::class, 'destroy'])->name('inventory.products.destroy');

    // Recipes
    Route::get('/recipes', [RecipeController::class, 'index'])->name('recipes.index');
    Route::get('/recipes/import', [RecipeImportController::class, 'create'])->name('recipes.import.create');
    Route::post('/recipes/import/preview', [RecipeImportController::class, 'preview'])->name('recipes.import.preview');
    Route::post('/recipes/import', [RecipeImportController::class, 'store'])->name('recipes.import.store');
    Route::get('/recipes/create', [RecipeController::class, 'create'])->name('recipes.create');
    Route::post('/recipes', [RecipeController::class, 'store'])->name('recipes.store');
    Route::get('/recipes/{recipe}', [RecipeController::class, 'show'])->name('recipes.show');
    Route::get('/recipes/{recipe}/edit', [RecipeController::class, 'edit'])->name('recipes.edit');
    Route::put('/recipes/{recipe}', [RecipeController::class, 'update'])->name('recipes.update');
    Route::delete('/recipes/{recipe}', [RecipeController::class, 'destroy'])->name('recipes.destroy');
    Route::post('/recipes/{recipe}/cook', [RecipeController::class, 'cook'])->name('recipes.cook');
    Route::post('/recipes/{recipe}/favorite', [RecipeController::class, 'toggleFavorite'])->name('recipes.favorite');

    // Recently cooked history
    Route::get('/cooked', [CookedController::class, 'index'])->name('cooked.index');

    // Settings
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/categories', [CategoryController::class, 'store'])->name('settings.categories.store');
    Route::put('/settings/categories/{category}', [CategoryController::class, 'update'])->name('settings.categories.update');
    Route::delete('/settings/categories/{category}', [CategoryController::class, 'destroy'])->name('settings.categories.destroy');

    // About & Guide
    Route::view('/about', 'about')->name('about');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
