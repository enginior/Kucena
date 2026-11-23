<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    public const TYPES = ['added', 'updated', 'removed', 'consumed'];

    protected $fillable = [
        'user_id',
        'inventory_item_id',
        'ingredient_id',
        'product_id',
        'recipe_id',
        'type',
        'quantity_change',
        'quantity_after',
        'unit',
        'note',
    ];

    protected $casts = [
        'quantity_change' => 'float',
        'quantity_after' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    /**
     * Human readable name of the stock that moved, preferring the branded
     * product when the movement came from one.
     */
    public function getLabelAttribute(): string
    {
        return $this->product?->name
            ?? $this->ingredient?->name
            ?? 'Deleted item';
    }

    /**
     * Whether this movement increased stock.
     */
    public function getIsIncreaseAttribute(): bool
    {
        return $this->quantity_change > 0;
    }
}
