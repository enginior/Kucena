<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Ingredient extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'unit',
        'image',
        'notes',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    public function recipes(): BelongsToMany
    {
        return $this->belongsToMany(Recipe::class, 'recipe_ingredients')
            ->withPivot('quantity', 'unit', 'notes');
    }

    /**
     * Find an ingredient case-insensitively by trimmed name (falling back to
     * singular/plural matches against existing ingredients), or create it.
     */
    public static function findOrCreateByName(string $name, array $attributes = []): self
    {
        $clean = trim($name);
        $lower = mb_strtolower($clean);

        $existing = static::whereRaw('LOWER(name) = ?', [$lower])->first();

        if ($existing) {
            return $existing;
        }

        if (mb_strlen($clean) >= 3) {
            $variants = collect([Str::singular($clean), Str::plural($clean)])
                ->map(fn (string $variant) => mb_strtolower(trim($variant)))
                ->filter(fn (string $variant) => $variant !== '' && $variant !== $lower)
                ->unique()
                ->values()
                ->all();

            if ($variants !== []) {
                $placeholders = implode(',', array_fill(0, count($variants), '?'));
                $variantMatch = static::whereRaw("LOWER(name) IN ({$placeholders})", $variants)->first();

                if ($variantMatch) {
                    return $variantMatch;
                }
            }
        }

        return static::create(array_merge($attributes, ['name' => $clean]));
    }
}
