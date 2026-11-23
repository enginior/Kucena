<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class RecipeAvailabilityService
{
    public function __construct(
        protected InventoryService $inventory,
        protected UnitConversionService $units,
    ) {
    }

    /**
     * Evaluate how much of a recipe's ingredients are available from inventory.
     *
     * Returns an array with a per-ingredient breakdown and a summary:
     * [
     *   'total' => int,
     *   'available_count' => int,
     *   'ingredients' => [
     *     [
     *       'recipe_ingredient_id' => int,
     *       'name' => string,
     *       'required_quantity' => float,
     *       'required_unit' => string|null,
     *       'available_quantity' => float,
     *       'status' => 'available'|'insufficient'|'missing'|'manual',
     *     ], ...
     *   ]
     * ]
     */
    public function summarize(Recipe $recipe, ?User $user = null): array
    {
        $items = $recipe->recipeIngredients()
            ->with('ingredient')
            ->get()
            ->map(fn (RecipeIngredient $ri) => $this->evaluate($ri, $user));

        $available = $items->filter(fn ($item) => $item['status'] === 'available')->count();

        return [
            'total' => $items->count(),
            'available_count' => $available,
            'ingredients' => $items->all(),
        ];
    }

    /**
     * Classify a recipe into a simple availability status.
     *
     * Returns one of:
     * - 'ready':    every ingredient is fully available
     * - 'almost':   at least one ingredient available, but not all
     * - 'not-ready': no ingredient is available
     * - 'unknown':  the recipe has no ingredients to evaluate
     */
    public function status(Recipe $recipe, ?User $user = null): string
    {
        return $this->statusFromSummary($this->summarize($recipe, $user));
    }

    /**
     * Classify a summarize() result into a simple availability status.
     */
    public function statusFromSummary(array $summary): string
    {
        if ($summary['total'] === 0) {
            return 'unknown';
        }

        $statuses = collect($summary['ingredients'])->pluck('status');

        if ($statuses->every(fn (string $status) => $status === 'available')) {
            return 'ready';
        }

        if ($statuses->contains('available')) {
            return 'almost';
        }

        return 'not-ready';
    }

    /**
     * Compute the availability status for many recipes at once, reusing a
     * single set of inventory queries instead of querying per ingredient.
     *
     * Returns: [recipe_id => 'ready'|'almost'|'not-ready'|'unknown']
     */
    public function statuses(Collection $recipes, ?User $user = null): array
    {
        $result = [];

        if ($recipes->isEmpty()) {
            return $result;
        }

        $recipes->load(['recipeIngredients.ingredient']);

        $rowsByIngredient = $this->inventoryRowsGroupedByIngredient($recipes, $user);

        foreach ($recipes as $recipe) {
            $items = $recipe->recipeIngredients
                ->map(fn (RecipeIngredient $ri) => $this->evaluate(
                    $ri,
                    $user,
                    $rowsByIngredient->get($ri->ingredient_id, collect()),
                ));

            $summary = [
                'total' => $items->count(),
                'available_count' => $items->where('status', 'available')->count(),
                'ingredients' => $items->all(),
            ];

            $result[$recipe->id] = $this->statusFromSummary($summary);
        }

        return $result;
    }

    /**
     * Fetch all inventory rows that could serve any of the recipes'
     * ingredients, grouped by the generic ingredient they map to.
     */
    protected function inventoryRowsGroupedByIngredient(Collection $recipes, ?User $user): SupportCollection
    {
        $ingredientIds = $recipes->flatMap->recipeIngredients
            ->pluck('ingredient_id')
            ->filter()
            ->unique()
            ->values();

        $productIds = Product::whereIn('ingredient_id', $ingredientIds)->pluck('id');

        $rows = InventoryItem::query()
            ->where(fn ($q) => $q
                ->whereIn('ingredient_id', $ingredientIds)
                ->orWhereIn('product_id', $productIds)
            )
            ->when($user?->id, fn ($q, $userId) => $q->where('user_id', $userId))
            ->get();

        $productMap = Product::whereIn('id', $rows->pluck('product_id')->filter()->unique())
            ->pluck('ingredient_id', 'id');

        return $rows->groupBy(function (InventoryItem $row) use ($productMap) {
            return $row->ingredient_id ?? ($productMap[$row->product_id] ?? null);
        });
    }

    /**
     * Compare a single recipe ingredient against available inventory.
     */
    protected function evaluate(RecipeIngredient $ri, ?User $user = null, ?SupportCollection $rows = null): array
    {
        $required = (float) $ri->quantity;
        $requiredUnit = $ri->unit;

        $rows = $rows ?? $this->inventory->inventoryItemsForIngredient($ri->ingredient_id, $user);

        if ($rows->isEmpty()) {
            return $this->result($ri, 0.0, 'missing');
        }

        $available = 0.0;
        $hasUnconvertible = false;

        foreach ($rows as $row) {
            $converted = $this->units->convert((float) $row->quantity, $row->unit, $requiredUnit);

            if ($converted === null) {
                $hasUnconvertible = true;
                continue;
            }

            $available += $converted;
        }

        if ($requiredUnit === null) {
            $status = 'manual';
        } elseif ($available >= $required) {
            $status = 'available';
        } elseif ($hasUnconvertible) {
            $status = 'manual';
        } elseif ($available > 0) {
            $status = 'insufficient';
        } else {
            $status = 'missing';
        }

        return $this->result($ri, $available, $status);
    }

    /**
     * Build the result array for a single recipe ingredient.
     */
    protected function result(RecipeIngredient $ri, float $available, string $status): array
    {
        return [
            'recipe_ingredient_id' => $ri->id,
            'name' => $ri->ingredient?->name ?? 'Unknown',
            'required_quantity' => (float) $ri->quantity,
            'required_unit' => $ri->unit,
            'available_quantity' => $available,
            'status' => $status,
        ];
    }
}
