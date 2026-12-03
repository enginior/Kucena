<?php

namespace App\Services;

/**
 * Turns a free-text recipe ingredient line ("1 1/2 cups jasmine rice") into a
 * structured name, quantity, and unit. Units it does not recognise are left
 * out instead of guessed at.
 */
class IngredientLineParser
{
    /**
     * Unicode vulgar fractions mapped to their plain-text form.
     */
    private const FRACTIONS = [
        '½' => '1/2', '⅓' => '1/3', '⅔' => '2/3',
        '¼' => '1/4', '¾' => '3/4',
        '⅕' => '1/5', '⅖' => '2/5', '⅗' => '3/5', '⅘' => '4/5',
        '⅙' => '1/6', '⅚' => '5/6',
        '⅛' => '1/8', '⅜' => '3/8', '⅝' => '5/8', '⅞' => '7/8',
    ];

    /**
     * Recognised units, normalised to the spellings the app uses.
     *
     * @var array<string, string>
     */
    private const UNITS = [
        'g' => 'g', 'gram' => 'g', 'grams' => 'g',
        'kg' => 'kg', 'kilo' => 'kg', 'kilos' => 'kg', 'kilogram' => 'kg', 'kilograms' => 'kg',
        'mg' => 'mg',
        'ml' => 'ml', 'milliliter' => 'ml', 'milliliters' => 'ml', 'millilitre' => 'ml', 'millilitres' => 'ml',
        'l' => 'L', 'liter' => 'L', 'liters' => 'L', 'litre' => 'L', 'litres' => 'L',
        'tsp' => 'tsp', 'teaspoon' => 'tsp', 'teaspoons' => 'tsp',
        'tbsp' => 'tbsp', 'tablespoon' => 'tbsp', 'tablespoons' => 'tbsp',
        'cup' => 'cup', 'cups' => 'cup',
        'pc' => 'pcs', 'pcs' => 'pcs', 'piece' => 'pcs', 'pieces' => 'pcs',
        'clove' => 'cloves', 'cloves' => 'cloves',
        'can' => 'can', 'cans' => 'can',
        'bottle' => 'bottle', 'bottles' => 'bottle',
        'pack' => 'pack', 'packs' => 'pack', 'package' => 'pack', 'packages' => 'pack',
        'packet' => 'pack', 'packets' => 'pack', 'sachet' => 'sachet', 'sachets' => 'sachet',
        'bundle' => 'bundle', 'bundles' => 'bundle', 'bunch' => 'bundle', 'bunches' => 'bundle',
        'stalk' => 'stalk', 'stalks' => 'stalk',
        'slice' => 'slice', 'slices' => 'slice',
        'head' => 'head', 'heads' => 'head',
        'pinch' => 'pinch', 'pinches' => 'pinch',
        'sprig' => 'sprig', 'sprigs' => 'sprig',
        'stick' => 'stick', 'sticks' => 'stick',
        'oz' => 'oz', 'ounce' => 'oz', 'ounces' => 'oz',
        'lb' => 'lb', 'lbs' => 'lb', 'pound' => 'lb', 'pounds' => 'lb',
    ];

    /**
     * Trailing single-word prep/cut descriptors extracted into notes.
     */
    private const PREP_WORDS = 'quartered|halved|cubed|diced|minced|chopped|sliced|crushed|peeled|julienned|shredded|grated|crumbled|drained|rinsed|cleaned|trimmed|wedged|beaten|whisked|melted|softened|toasted|optional';

    /**
     * Parse one ingredient line into name/quantity/unit/notes.
     *
     * @return array{name: string, quantity: float, unit: string|null, notes: string|null}
     */
    public function parse(string $line): array
    {
        $original = trim($line);

        $normalized = $this->normalizeFractions($original);
        $normalized = trim(preg_replace('/\s+/u', ' ', $normalized) ?? $normalized);
        $normalized = ltrim($normalized, "-–—•*· \t");

        [$quantity, $rest] = $this->extractQuantity($normalized);

        $unit = null;
        $notes = [];

        if ($quantity !== null) {
            if (preg_match('/^\(([^)]+)\)\s*/', $rest, $m)) {
                $notes[] = $m[1];
                $rest = substr($rest, strlen($m[0]));
            }

            $parts = explode(' ', $rest, 2);
            $candidate = strtolower(rtrim($parts[0], ".,;:()"));

            if ($candidate !== '' && isset(self::UNITS[$candidate])) {
                $unit = self::UNITS[$candidate];
                $rest = $parts[1] ?? '';
            }
        }

        [$rest, $extractedNotes] = $this->extractDescriptions($rest, $quantity !== null);
        $notes = array_merge($notes, $extractedNotes);

        $name = $this->cleanName($rest);

        if ($name === '') {
            $name = $original;
            $notes = [];
        }

        return [
            'name' => $name,
            'quantity' => $quantity ?? 0.0,
            'unit' => $unit,
            'notes' => $this->formatNotes($notes),
        ];
    }

    /**
     * Separate parenthetical, comma-delimited, and trailing prep/cut
     * descriptions from the core ingredient name.
     *
     * @return array{0: string, 1: array<int, string>}
     */
    protected function extractDescriptions(string $text, bool $hasQuantity): array
    {
        $notes = [];

        if (preg_match_all('/\(([^)]+)\)/', $text, $matches)) {
            foreach ($matches[1] as $paren) {
                $notes[] = $paren;
            }
            $text = trim(preg_replace('/\s*\([^)]+\)\s*/', ' ', $text) ?? $text);
        }

        if (str_contains($text, ',')) {
            [$beforeComma, $afterComma] = array_map('trim', explode(',', $text, 2));

            if ($beforeComma !== '' && $afterComma !== '') {
                $text = $beforeComma;
                $notes[] = $afterComma;
            }
        }

        if ($hasQuantity) {
            if (preg_match('/^(.+?)\s+((?:cut|sliced|chopped|diced|torn|broken)\s+into\b.+|(?:peeled|seeded|stemmed|cored|halved|trimmed|cleaned|washed)\s+and\s+.+)$/i', $text, $m)) {
                $text = trim($m[1]);
                $notes[] = trim($m[2]);
            }

            $prepPattern = '/^(.+?)\s+((?:'.self::PREP_WORDS.')(?:\s*(?:,|and)\s*(?:'.self::PREP_WORDS.'))*)$/i';
            if (preg_match($prepPattern, $text, $m)) {
                $text = trim($m[1]);
                $notes[] = trim($m[2]);
            }
        }

        return [$text, $notes];
    }

    /**
     * Clean, deduplicate, and join extracted prep notes into a single string.
     *
     * @param  array<int, string>  $notes
     */
    protected function formatNotes(array $notes): ?string
    {
        $cleaned = collect($notes)
            ->map(fn (string $note) => trim($note, " \t.,;:-–—"))
            ->filter()
            ->unique(fn (string $note) => mb_strtolower($note))
            ->values();

        return $cleaned->isEmpty() ? null : $cleaned->implode(', ');
    }

    /**
     * Replace unicode fractions with plain text, keeping mixed numbers apart.
     */
    protected function normalizeFractions(string $line): string
    {
        $fractions = implode('', array_keys(self::FRACTIONS));

        // "1½" becomes "1 1/2" before the fraction itself is rewritten.
        $line = preg_replace('/(\d)(['.$fractions.'])/u', '$1 $2', $line) ?? $line;

        return strtr($line, self::FRACTIONS);
    }

    /**
     * Pull a leading quantity off the line, returning it with the remainder.
     *
     * @return array{0: float|null, 1: string}
     */
    protected function extractQuantity(string $line): array
    {
        // Mixed number with a space: "1 1/2"
        if (preg_match('/^(\d+)\s+(\d+)\/(\d+)\b\s*/', $line, $m)) {
            return [$this->mixed($m[1], $m[2], $m[3]), substr($line, strlen($m[0]))];
        }

        // Mixed number with a hyphen: "1-1/2"
        if (preg_match('/^(\d+)-(\d+)\/(\d+)\b\s*/', $line, $m)) {
            return [$this->mixed($m[1], $m[2], $m[3]), substr($line, strlen($m[0]))];
        }

        // Plain fraction: "1/2"
        if (preg_match('/^(\d+)\/(\d+)\b\s*/', $line, $m)) {
            $denominator = (float) $m[2];

            return [$denominator == 0.0 ? 0.0 : (float) $m[1] / $denominator, substr($line, strlen($m[0]))];
        }

        // Range: "2-3" or "2 to 3" — the lower bound is used.
        if (preg_match('/^(\d+(?:\.\d+)?)\s*(?:-|–|—|to)\s*\d+(?:\.\d+)?\b\s*/i', $line, $m)) {
            return [(float) $m[1], substr($line, strlen($m[0]))];
        }

        // Plain number: "2", "1.5"
        if (preg_match('/^(\d+(?:\.\d+)?)\b\s*/', $line, $m)) {
            return [(float) $m[1], substr($line, strlen($m[0]))];
        }

        return [null, $line];
    }

    /**
     * Add a whole number and a fraction together.
     */
    protected function mixed(string $whole, string $numerator, string $denominator): float
    {
        $denominator = (float) $denominator;

        if ($denominator == 0.0) {
            return (float) $whole;
        }

        return (float) $whole + ((float) $numerator / $denominator);
    }

    /**
     * Tidy the remaining text into a usable ingredient name.
     */
    protected function cleanName(string $name): string
    {
        $name = trim($name);
        $name = preg_replace('/^of\s+/i', '', $name) ?? $name;
        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;

        return trim($name, " \t.,;:-–—");
    }
}
