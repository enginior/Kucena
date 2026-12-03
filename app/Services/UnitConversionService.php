<?php

namespace App\Services;

class UnitConversionService
{
    /**
     * Unit families keyed by their base unit. Each unit maps to its
     * multiplier relative to the family's base unit.
     *
     * @var array<string, array<string, float>>
     */
    private const FAMILIES = [
        'g' => [
            'kg' => 1000.0,
            'g' => 1.0,
            'mg' => 0.001,
            'oz' => 28.349523125,
            'lb' => 453.59237,
            'lbs' => 453.59237,
        ],
        'ml' => [
            'l' => 1000.0,
            'ml' => 1.0,
            'tsp' => 5.0,
            'tbsp' => 15.0,
            'cup' => 240.0,
            'cups' => 240.0,
        ],
        'pcs' => [
            'pcs' => 1.0,
            'pc' => 1.0,
            'piece' => 1.0,
            'pieces' => 1.0,
        ],
    ];

    /**
     * Convert a quantity between two units. Returns null if the conversion
     * is not supported (units differ in kind), so callers can flag the
     * comparison for manual review instead of guessing.
     */
    public function convert(float $value, ?string $from, ?string $to): ?float
    {
        $from = $this->normalize($from);
        $to = $this->normalize($to);

        if ($from === $to) {
            return $value;
        }

        $family = $this->familyOf($from);
        $targetFamily = $this->familyOf($to);

        if ($family === null || $family !== $targetFamily) {
            return null;
        }

        $factorFrom = self::FAMILIES[$family][$from];
        $factorTo = self::FAMILIES[$family][$to];

        return $value * $factorFrom / $factorTo;
    }

    /**
     * Returns whether two units are convertible to one another.
     */
    public function supports(string|int|float|null $from, string|int|float|null $to): bool
    {
        $from = $this->normalize($from);
        $to = $this->normalize($to);

        if ($from === $to) {
            return true;
        }

        $family = $this->familyOf($from);
        $targetFamily = $this->familyOf($to);

        return $family !== null && $family === $targetFamily;
    }

    /**
     * Normalize a unit to a canonical lowercase key.
     */
    private function normalize(string|int|float|null $unit): ?string
    {
        if ($unit === null) {
            return null;
        }

        $unit = strtolower(trim((string) $unit));

        return $unit === '' ? null : $unit;
    }

    /**
     * Find the family a normalized unit belongs to, else null.
     */
    private function familyOf(?string $unit): ?string
    {
        if ($unit === null) {
            return null;
        }

        foreach (self::FAMILIES as $family => $units) {
            if (array_key_exists($unit, $units)) {
                return $family;
            }
        }

        return null;
    }
}
