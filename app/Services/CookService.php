<?php

namespace App\Services;

use App\Models\CookedEntry;
use App\Models\InventoryItem;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CookService
{
    public function __construct(
        protected InventoryService $inventory,
        protected UnitConversionService $units,
    ) {
    }

    /**
     * Mark a recipe as cooked and optionally deduct its ingredients from the
     * inventory. Stock is consumed soonest-expiring first so older items get
     * used up before newer ones.
     *
     * Returns the cooked entry plus a per-ingredient report:
     * [
     *   'entry' => CookedEntry,
     *   'deducted' => bool,
     *   'lines' => [['name', 'required', 'unit', 'deducted', 'status'], ...],
     *   'shortages' => [['name', 'missing', 'unit'], ...],
     *   'manual' => [ingredient names needing a manual check],
     * ]
     */
    public function cook(Recipe $recipe, User $user, bool $deduct = true, float $scale = 1.0): array
    {
        $scale = max(0.25, min(20.0, $scale));

        return DB::transaction(function () use ($recipe, $user, $deduct, $scale) {
            $entry = $user->cookedEntries()->create([
                'recipe_id' => $recipe->id,
                'cooked_at' => now(),
            ]);

            $lines = [];
            $shortages = [];
            $manual = [];

            if ($deduct) {
                $recipe->loadMissing('recipeIngredients.ingredient');

                foreach ($recipe->recipeIngredients as $recipeIngredient) {
                    $line = $this->consumeIngredient($recipeIngredient, $recipe, $user, $scale);

                    $lines[] = $line;

                    if ($line['status'] === 'partial' || $line['status'] === 'missing') {
                        $shortages[] = [
                            'name' => $line['name'],
                            'missing' => round($line['required'] - $line['deducted'], 3),
                            'unit' => $line['unit'],
                        ];
                    }

                    if ($line['status'] === 'manual') {
                        $manual[] = $line['name'];
                    }
                }
            }

            return [
                'entry' => $entry,
                'deducted' => $deduct,
                'lines' => $lines,
                'shortages' => $shortages,
                'manual' => $manual,
            ];
        });
    }

    /**
     * Deduct one recipe ingredient across the inventory rows that can serve it.
     */
    protected function consumeIngredient(RecipeIngredient $recipeIngredient, Recipe $recipe, User $user, float $scale = 1.0): array
    {
        $required = round((float) $recipeIngredient->quantity * $scale, 3);
        $unit = $recipeIngredient->unit;
        $name = $recipeIngredient->ingredient?->name ?? 'Unknown';

        if ($required <= 0) {
            return $this->line($name, $required, $unit, 0.0, 'skipped');
        }

        // Unknown units are never guessed at; leave them for manual review.
        if ($unit === null) {
            return $this->line($name, $required, $unit, 0.0, 'manual');
        }

        $rows = $this->inventory->inventoryItemsForIngredient($recipeIngredient->ingredient_id, $user)
            ->sortBy(fn (InventoryItem $item) => [
                $item->expiration_date === null ? 1 : 0,
                $item->expiration_date?->timestamp ?? PHP_INT_MAX,
                $item->id,
            ])
            ->values();

        $remaining = $required;
        $needsManualReview = false;

        foreach ($rows as $row) {
            if ($remaining <= 0.0001) {
                break;
            }

            $availableInRequiredUnit = $this->units->convert((float) $row->quantity, $row->unit, $unit);

            if ($availableInRequiredUnit === null) {
                $needsManualReview = true;

                continue;
            }

            if ($availableInRequiredUnit <= 0) {
                continue;
            }

            $take = min($availableInRequiredUnit, $remaining);
            $takeInRowUnit = $this->units->convert($take, $unit, $row->unit);

            if ($takeInRowUnit === null) {
                $needsManualReview = true;

                continue;
            }

            $consumed = $this->inventory->consume(
                $row,
                $takeInRowUnit,
                $recipe->id,
                'Cooked: '.$recipe->name,
            );

            if ($consumed <= 0) {
                continue;
            }

            $consumedInRequiredUnit = $this->units->convert($consumed, $row->unit, $unit) ?? $take;
            $remaining = max(0.0, $remaining - $consumedInRequiredUnit);
        }

        $deducted = round($required - $remaining, 3);

        return match (true) {
            $remaining <= 0.0001 => $this->line($name, $required, $unit, $deducted, 'deducted'),
            $deducted > 0 => $this->line($name, $required, $unit, $deducted, 'partial'),
            $needsManualReview => $this->line($name, $required, $unit, 0.0, 'manual'),
            default => $this->line($name, $required, $unit, 0.0, 'missing'),
        };
    }

    /**
     * Build a single ingredient line for the cooking report.
     */
    protected function line(string $name, float $required, ?string $unit, float $deducted, string $status): array
    {
        return [
            'name' => $name,
            'required' => $required,
            'unit' => $unit,
            'deducted' => $deducted,
            'status' => $status,
        ];
    }
}
