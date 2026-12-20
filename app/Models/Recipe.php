<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Recipe extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'source_name',
        'source_url',
        'description',
        'image',
        'servings',
        'instructions',
        'tags',
        'is_favorite',
    ];

    protected $casts = [
        'instructions' => 'array',
        'tags' => 'array',
        'is_favorite' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'recipe_ingredients')
            ->withPivot('quantity', 'unit', 'notes');
    }

    public function recipeIngredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class);
    }

    public function mealPlans(): HasMany
    {
        return $this->hasMany(MealPlan::class);
    }

    public function cookedEntries(): HasMany
    {
        return $this->hasMany(CookedEntry::class);
    }

    public function latestCookedEntry(): HasOne
    {
        return $this->hasOne(CookedEntry::class)->latestOfMany('cooked_at');
    }
}
