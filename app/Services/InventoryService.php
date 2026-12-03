<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;

class InventoryService
{
    public function __construct(protected ImageService $images) {}

    /**
     * Create a new inventory item.
     *
     * Accepts either a "fresh" generic ingredient (type = ingredient)
     * or a "packaged" branded product (type = product). Missing
     * ingredients/products are created on the fly so adding an item
     * requires as few actions as possible.
     */
    public function add(array $data, User $user): InventoryItem
    {
        $data['user_id'] = $user->id;
        $data['image'] = $this->processImage($data['image'] ?? null);

        if (($data['type'] ?? 'ingredient') === 'product') {
            $data['product_id'] = $this->resolveProduct($data);
            $data['ingredient_id'] = null;
        } else {
            $data['ingredient_id'] = $this->resolveIngredient($data);
            $data['product_id'] = null;
        }

        $data['unit'] = $this->resolveDefaultUnit($data);

        $item = InventoryItem::create($this->extractItemFields($data));

        if ((float) $item->quantity > 0) {
            $this->recordMovement($item, 'added', (float) $item->quantity, 'Added to inventory');
        }

        return $item;
    }

    /**
     * Update an existing inventory item's fields and quantity.
     */
    public function update(InventoryItem $item, array $data): InventoryItem
    {
        if (($data['type'] ?? null) === 'product') {
            $data['product_id'] = $this->resolveProduct($data);
            $data['ingredient_id'] = null;
        } elseif (($data['type'] ?? null) === 'ingredient') {
            $data['ingredient_id'] = $this->resolveIngredient($data);
            $data['product_id'] = null;
        }

        $data['user_id'] = $data['user_id'] ?? $item->user_id;
        $data['unit'] = $this->resolveDefaultUnit($data);
        $beforeQuantity = (float) $item->quantity;

        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            $this->images->delete($item->image);
            $data['image'] = $this->processImage($data['image']);
        } else {
            $data['image'] = $item->image;
        }

        $item->update($this->extractItemFields($data));

        $delta = round((float) $item->quantity - $beforeQuantity, 3);
        if ($delta !== 0.0) {
            $this->recordMovement(
                $item,
                'updated',
                $delta,
                sprintf('Quantity adjusted from %s to %s', $beforeQuantity, (float) $item->quantity),
            );
        }

        return $item;
    }

    /**
     * Remove an inventory item.
     */
    public function remove(InventoryItem $item): void
    {
        if ((float) $item->quantity > 0) {
            $this->recordMovement(
                $item,
                'removed',
                -(float) $item->quantity,
                'Removed from inventory',
                null,
                0.0,
            );
        }

        $this->images->delete($item->image);
        $item->delete();
    }

    /**
     * Consume stock from a single inventory item, in that item's own unit.
     * Returns how much was actually consumed (never more than is on hand).
     */
    public function consume(InventoryItem $item, float $amount, ?int $recipeId = null, ?string $note = null): float
    {
        $before = (float) $item->quantity;
        $consumed = min(max($amount, 0.0), $before);

        if ($consumed <= 0.0) {
            return 0.0;
        }

        $after = round($before - $consumed, 3);
        $item->update(['quantity' => $after]);

        $this->recordMovement($item, 'consumed', -$consumed, $note, $recipeId, $after);

        return $consumed;
    }

    /**
     * Adjust an inventory item's quantity by a signed delta (clamped at 0)
     * and record the stock movement.
     */
    public function adjustQuantity(InventoryItem $item, float $delta): InventoryItem
    {
        $before = (float) $item->quantity;
        $after = max(0.0, round($before + $delta, 3));
        $applied = round($after - $before, 3);

        if ($applied !== 0.0) {
            $item->update(['quantity' => $after]);

            $this->recordMovement(
                $item,
                'updated',
                $applied,
                sprintf('Quantity adjusted from %s to %s', $before, $after),
                null,
                $after,
            );
        }

        return $item;
    }

    /**
     * Inventory items with stock on hand that expire within the given window,
     * including anything already expired. Soonest expiry first.
     */
    public function expiringSoon(User $user, int $days = 7): Collection
    {
        return InventoryItem::query()
            ->where('user_id', $user->id)
            ->where('quantity', '>', 0)
            ->whereNotNull('expiration_date')
            ->whereDate('expiration_date', '<=', now()->addDays($days)->toDateString())
            ->with(['ingredient.category', 'product.ingredient'])
            ->orderBy('expiration_date')
            ->get();
    }

    /**
     * Record a stock movement so the inventory history can show what changed.
     */
    protected function recordMovement(
        InventoryItem $item,
        string $type,
        float $change,
        ?string $note = null,
        ?int $recipeId = null,
        ?float $quantityAfter = null,
    ): InventoryMovement {
        return InventoryMovement::create([
            'user_id' => $item->user_id,
            'inventory_item_id' => $item->id,
            'ingredient_id' => $item->ingredient_id,
            'product_id' => $item->product_id,
            'recipe_id' => $recipeId,
            'type' => $type,
            'quantity_change' => round($change, 3),
            'quantity_after' => $quantityAfter ?? round((float) $item->quantity, 3),
            'unit' => $item->unit,
            'note' => $note,
        ]);
    }

    /**
     * Aggregate available inventory quantity, grouped by generic ingredient.
     * Inventory referencing a product is attributed to its linked ingredient,
     * so a branded product counts toward its generic ingredient.
     */
    public function availableIngredients(?User $user = null): Collection
    {
        $userId = $user?->id;

        $directSums = InventoryItem::query()
            ->whereNotNull('ingredient_id')
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->selectRaw('ingredient_id, SUM(quantity) as total')
            ->groupBy('ingredient_id')
            ->pluck('total', 'ingredient_id');

        $productSums = InventoryItem::query()
            ->join('products', 'products.id', '=', 'inventory_items.product_id')
            ->whereNotNull('products.ingredient_id')
            ->when($userId, fn ($q) => $q->where('inventory_items.user_id', $userId))
            ->selectRaw('products.ingredient_id as ingredient_id, SUM(inventory_items.quantity) as total')
            ->groupBy('products.ingredient_id')
            ->pluck('total', 'ingredient_id');

        $ingredientIds = $directSums->keys()
            ->merge($productSums->keys())
            ->unique()
            ->values();

        if ($ingredientIds->isEmpty()) {
            return new Collection;
        }

        return Ingredient::query()
            ->with('category')
            ->whereIn('id', $ingredientIds)
            ->get()
            ->map(function (Ingredient $ingredient) use ($directSums, $productSums) {
                $ingredient->available_quantity = (float) ($directSums[$ingredient->id] ?? 0)
                    + (float) ($productSums[$ingredient->id] ?? 0);

                return $ingredient;
            });
    }

    /**
     * Return raw inventory item rows for an ingredient, including items linked
     * through its branded products. Used by availability checks so each row's
     * quantity can be converted from its own unit.
     */
    public function inventoryItemsForIngredient(int $ingredientId, ?User $user = null): Collection
    {
        return InventoryItem::query()
            ->where(fn ($q) => $q
                ->where('ingredient_id', $ingredientId)
                ->orWhereIn('product_id', Product::where('ingredient_id', $ingredientId)->pluck('id'))
            )
            ->when($user?->id, fn ($q, $userId) => $q->where('user_id', $userId))
            ->get();
    }

    /**
     * Resolve the ingredient for an inventory item. Prefers an existing
     * ingredient passed by ID; otherwise falls back to creating (or reusing)
     * an ingredient by name. Returns null when neither is available.
     */
    protected function resolveIngredient(array $data): ?int
    {
        if (! empty($data['ingredient_id'])) {
            return (int) $data['ingredient_id'];
        }

        $name = trim($data['name'] ?? '');
        if ($name === '') {
            return null;
        }

        $ingredient = Ingredient::findOrCreateByName($name, [
            'category_id' => $data['category_id'] ?? null,
            'unit' => $data['unit'] ?? null,
        ]);

        return $ingredient->id;
    }

    /**
     * Resolve the unit for an inventory item, falling back to the linked
     * ingredient's default unit when no explicit unit was provided.
     */
    protected function resolveDefaultUnit(array $data): ?string
    {
        if (isset($data['unit']) && trim((string) $data['unit']) !== '') {
            return trim((string) $data['unit']);
        }

        if (! empty($data['ingredient_id'])) {
            return Ingredient::find($data['ingredient_id'])?->unit;
        }

        if (! empty($data['product_id'])) {
            return Product::with('ingredient')->find($data['product_id'])?->ingredient?->unit;
        }

        return null;
    }

    /**
     * Resolve the branded product for an inventory item. Prefers an existing
     * product passed by ID; otherwise falls back to finding (or creating) a
     * product by name + brand. Returns null when neither is available.
     */
    protected function resolveProduct(array $data): ?int
    {
        if (! empty($data['product_id'])) {
            return (int) $data['product_id'];
        }

        $name = trim($data['product_name'] ?? '');
        if ($name === '') {
            return null;
        }

        $brand = trim($data['brand'] ?? '');

        $product = Product::where('name', $name)
            ->when($brand !== '', fn ($q) => $q->where('brand', $brand))
            ->first();

        if (! $product) {
            $product = Product::create([
                'name' => $name,
                'brand' => $brand !== '' ? $brand : null,
                'barcode' => $data['barcode'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'package_size' => $data['package_size'] ?? null,
                'ingredient_id' => $this->resolveIngredient($data),
            ]);
        }

        return $product->id;
    }

    /**
     * Extract only the fields stored on an inventory item.
     */
    protected function extractItemFields(array $data): array
    {
        return [
            'user_id' => $data['user_id'] ?? null,
            'ingredient_id' => $data['ingredient_id'] ?? null,
            'product_id' => $data['product_id'] ?? null,
            'quantity' => $data['quantity'] ?? 0,
            'unit' => $data['unit'] ?? null,
            'location' => $data['location'] ?? null,
            'expiration_date' => $data['expiration_date'] ?? null,
            'image' => $data['image'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];
    }

    /**
     * Store an uploaded image if valid, otherwise clear the image.
     */
    protected function processImage(mixed $image): ?string
    {
        if ($image instanceof UploadedFile) {
            return $this->images->store($image, 'inventory');
        }

        return $image === null ? null : (string) $image;
    }
}
