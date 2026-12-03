<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryItem extends Model
{
    public const LOCATIONS = [
        'pantry' => 'Pantry',
        'fridge' => 'Fridge',
        'freezer' => 'Freezer',
    ];

    protected $fillable = [
        'user_id',
        'ingredient_id',
        'product_id',
        'quantity',
        'unit',
        'location',
        'expiration_date',
        'image',
        'notes',
    ];

    protected $casts = [
        'expiration_date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
