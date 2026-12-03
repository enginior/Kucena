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
     * Compute availability summaries for many recipes at once, reusing a single
     * set of inventory queries instead of querying per ingredient.
     *
     * Returns: [recipe_id => ['total' => int, 'available_count' => int, 'ingredients' => array]]
     */
    public function summaries(Collection $recipes, ?User $user = null): array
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

            $result[$recipe->id] = [
                'total' => $items->count(),
                'available_count' => $items->where('status', 'available')->count(),
                'ingredients' => $items->all(),
            ];
        }

        return $result;
    }

    /**
     * Compute the availability status for many recipes at once, reusing a
     * single set of inventory queries instead of querying per ingredient.
     *
     * Returns: [recipe_id => 'ready'|'almost'|'not-ready'|'unknown']
     */
    public function statuses(Collection $recipes, ?User $user = null): array
    {
        return collect($this->summaries($recipes, $user))
            ->map(fn (array $summary) => $this->statusFromSummary($summary))
            ->all();
    }

    /**
     * Rank recipes that can be cooked or use up ingredients expiring soon.
     *
     * Returns: [recipe_id => ['score' => float, 'available_count' => int, 'total' => int, 'expiring_matches' => string[]]]
     */
    public function suggestions(Collection $recipes, User $user, int $expiringDays = 7): array
    {
        if ($recipes->isEmpty()) {
            return [];
        }

        $summaries = $this->summaries($recipes, $user);

        $expiringIngredients = $this->inventory->expiringSoon($user, $expiringDays)
            ->mapWithKeys(function (InventoryItem $item) {
                $ingredientId = $item->ingredient_id ?? $item->product?->ingredient_id;
                $name = $item->ingredient?->name ?? $item->product?->ingredient?->name;

                return ($ingredientId && $name) ? [$ingredientId => $name] : [];
            });

        $ranked = [];

        foreach ($recipes as $recipe) {
            $summary = $summaries[$recipe->id] ?? ['total' => 0, 'available_count' => 0, 'ingredients' => []];

            if ($summary['total'] === 0) {
                continue;
            }

            $expiringMatches = $recipe->recipeIngredients
                ->map(fn (RecipeIngredient $ri) => $expiringIngredients->get($ri->ingredient_id))
                ->filter()
                ->unique()
                ->values()
                ->all();

            if ($summary['available_count'] === 0 && $expiringMatches === []) {
                continue;
            }

            $ratio = $summary['available_count'] / $summary['total'];
            $score = ($ratio * 100.0)
                + (count($expiringMatches) * 35.0)
                + ($summary['available_count'] === $summary['total'] ? 25.0 : 0.0);

            $ranked[$recipe->id] = [
                'score' => $score,
                'ratio' => $ratio,
                'available_count' => $summary['available_count'],
                'total' => $summary['total'],
                'name' => $recipe->name,
                'expiring_matches' => $expiringMatches,
            ];
        }

        uasort($ranked, function (array $a, array $b) {
            return $b['score'] <=> $a['score']
                ?: $b['ratio'] <=> $a['ratio']
                ?: $b['available_count'] <=> $a['available_count']
                ?: strcmp($a['name'], $b['name']);
        });

        return array_map(fn (array $entry) => [
            'score' => $entry['score'],
            'available_count' => $entry['available_count'],
            'total' => $entry['total'],
            'expiring_matches' => $entry['expiring_matches'],
        ], $ranked);
    }

    /**
     * Aggregate missing or short ingredients across a set of planned meals.
     *
     * @return array<int, array{name: string, required: float, available: float, missing: float, unit: ?string, status: string}>
     */
    public function missingForPlan(Collection $plans, User $user): array
    {
        if ($plans->isEmpty()) {
            return [];
        }

        $uniqueRecipes = new Collection($plans->pluck('recipe')->filter()->unique('id')->values());

        if ($uniqueRecipes->isEmpty()) {
            return [];
        }

        $uniqueRecipes->loadMissing('recipeIngredients.ingredient');
        $rowsByIngredient = $this->inventoryRowsGroupedByIngredient($uniqueRecipes, $user);

        $aggregated = [];

        foreach ($plans as $plan) {
            $recipe = $plan->recipe;

            if (! $recipe) {
                continue;
            }

            foreach ($recipe->recipeIngredients as $ri) {
                $ingredientId = $ri->ingredient_id;
                $name = $ri->ingredient?->name ?? 'Unknown';
                $qty = (float) $ri->quantity;
                $unit = $ri->unit;

                if (! isset($aggregated[$ingredientId])) {
                    $aggregated[$ingredientId] = [
                        'name' => $name,
                        'required' => $qty,
                        'unit' => $unit,
                        'manual' => $unit === null,
                    ];

                    continue;
                }

                if ($aggregated[$ingredientId]['manual'] || $unit === null) {
                    $aggregated[$ingredientId]['manual'] = true;

                    continue;
                }

                $converted = $this->units->convert($qty, $unit, $aggregated[$ingredientId]['unit']);

                if ($converted === null) {
                    $aggregated[$ingredientId]['manual'] = true;

                    continue;
                }

                $aggregated[$ingredientId]['required'] += $converted;
            }
        }

        $missing = [];

        foreach ($aggregated as $ingredientId => $need) {
            $rows = $rowsByIngredient->get($ingredientId, collect());
            $required = round($need['required'], 3);
            $unit = $need['unit'];

            if ($need['manual']) {
                $missing[] = [
                    'name' => $need['name'],
                    'required' => $required,
                    'available' => 0.0,
                    'missing' => $required,
                    'unit' => $unit,
                    'status' => 'manual',
                ];

                continue;
            }

            $available = 0.0;
            $hasUnconvertible = false;

            foreach ($rows as $row) {
                $converted = $this->units->convert((float) $row->quantity, $row->unit, $unit);

                if ($converted === null) {
                    $hasUnconvertible = true;

                    continue;
                }

                $available += $converted;
            }

            $available = round($available, 3);

            if ($available >= $required) {
                continue;
            }

            $status = match (true) {
                $rows->isEmpty() || $available <= 0.0 => $hasUnconvertible ? 'manual' : 'missing',
                $hasUnconvertible => 'manual',
                default => 'insufficient',
            };

            $missing[] = [
                'name' => $need['name'],
                'required' => $required,
                'available' => $available,
                'missing' => round(max(0.0, $required - $available), 3),
                'unit' => $unit,
                'status' => $status,
            ];
        }

        $priority = ['missing' => 0, 'insufficient' => 1, 'manual' => 2];

        usort($missing, function (array $a, array $b) use ($priority) {
            return ($priority[$a['status']] ?? 9) <=> ($priority[$b['status']] ?? 9)
                ?: strcmp($a['name'], $b['name']);
        });

        return $missing;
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
            'notes' => $ri->notes,
            'available_quantity' => $available,
            'status' => $status,
        ];
    }
}
