<?php

namespace App\Services;

use App\Exceptions\RecipeImportException;
use App\Support\UrlGuard;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Fetches a recipe page and turns its schema.org Recipe metadata (JSON-LD)
 * into a draft the user can review before saving. Falls back to OpenGraph
 * metadata when a page has no structured recipe data.
 */
class RecipeImportService
{
    /**
     * Refuse to parse pages larger than this (bytes).
     */
    public const MAX_BYTES = 2_000_000;

    public function __construct(protected IngredientLineParser $parser)
    {
    }

    /**
     * Fetch and parse a recipe from the given URL.
     *
     * @throws RecipeImportException
     */
    public function preview(string $url): array
    {
        $url = UrlGuard::normalize($url);

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new RecipeImportException('That does not look like a valid URL.');
        }

        if (! UrlGuard::isSafe($url)) {
            throw new RecipeImportException('That URL cannot be imported. Use a public recipe page.');
        }

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'KuCena/1.0 (self-hosted recipe importer)',
                'Accept' => 'text/html,application/xhtml+xml',
            ])->timeout(15)->get($url);
        } catch (ConnectionException) {
            throw new RecipeImportException('Could not reach that page. Check the URL and your connection.');
        }

        if (! $response->successful()) {
            $status = $response->status();

            if (in_array($status, [401, 403, 406, 429], true)) {
                throw new RecipeImportException(
                    'That page returned HTTP '.$status.'. This site may block automated fetches — try the Paste Page HTML tab instead.'
                );
            }

            throw new RecipeImportException('That page returned HTTP '.$status.'.');
        }

        $body = $response->body();

        if (strlen($body) > self::MAX_BYTES) {
            throw new RecipeImportException('That page is too large to import.');
        }

        $contentType = strtolower((string) $response->header('Content-Type'));

        if ($contentType !== '' && ! str_contains($contentType, 'html') && ! str_contains($contentType, 'xml')) {
            throw new RecipeImportException('That link is not an HTML page.');
        }

        return $this->parse($body, $url);
    }

    /**
     * Parse pasted recipe page HTML into a reviewable draft without fetching
     * over the network.
     *
     * @throws RecipeImportException
     */
    public function previewHtml(string $html, ?string $sourceUrl = null): array
    {
        if (trim($html) === '') {
            throw new RecipeImportException('Paste the recipe page HTML first.');
        }

        if (strlen($html) > self::MAX_BYTES) {
            throw new RecipeImportException('That HTML is too large to import.');
        }

        $url = '';
        $trimmedSource = trim((string) $sourceUrl);

        if ($trimmedSource !== '') {
            $normalized = UrlGuard::normalize($trimmedSource);

            if (filter_var($normalized, FILTER_VALIDATE_URL) === false || ! preg_match('#^https?://#i', $normalized)) {
                throw new RecipeImportException('That does not look like a valid source URL.');
            }

            $url = $normalized;
        } else {
            $url = $this->extractPageUrl($html);
        }

        return $this->parse($html, $url);
    }

    /**
     * Parse an already-fetched page into a reviewable recipe draft.
     */
    public function parse(string $html, string $url): array
    {
        $schema = $this->findRecipeNode($html);

        if ($schema === null) {
            return $this->fallbackDraft($html, $url);
        }

        $name = $this->text($schema['name'] ?? $schema['headline'] ?? '');

        if ($name === '') {
            return $this->fallbackDraft($html, $url);
        }

        return [
            'name' => $name,
            'source_name' => $this->sourceName($html, $url, $schema),
            'description' => $this->nullableText($schema['description'] ?? null),
            'servings' => $this->servings($schema['recipeYield'] ?? null),
            'tags' => $this->tags($schema),
            'instructions' => $this->instructions($schema['recipeInstructions'] ?? null),
            'image' => $this->image($schema['image'] ?? null, $url),
            'source_url' => $url !== '' ? $url : null,
            'ingredients' => $this->ingredients($schema['recipeIngredient'] ?? $schema['ingredients'] ?? []),
            'warning' => null,
        ];
    }

    /**
     * Extract the first schema.org Recipe object from the page's JSON-LD.
     */
    protected function findRecipeNode(string $html): ?array
    {
        if (! preg_match_all('/<script[^>]+type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $matches)) {
            return null;
        }

        foreach ($matches[1] as $json) {
            $decoded = json_decode(trim($json), true);

            if (! is_array($decoded)) {
                continue;
            }

            $found = $this->searchRecipe($decoded);

            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * Walk a decoded JSON-LD structure looking for a Recipe node.
     */
    protected function searchRecipe(array $node): ?array
    {
        if (isset($node['@type'])) {
            $types = is_array($node['@type']) ? $node['@type'] : [$node['@type']];

            if (in_array('Recipe', $types, true)) {
                return $node;
            }
        }

        foreach ($node as $value) {
            if (is_array($value)) {
                $found = $this->searchRecipe($value);

                if ($found !== null) {
                    return $found;
                }
            }
        }

        return null;
    }

    /**
     * Build a draft from OpenGraph metadata when no recipe schema exists.
     */
    protected function fallbackDraft(string $html, string $url): array
    {
        $title = $this->meta($html, 'og:title')
            ?? $this->firstMatch('/<title[^>]*>(.*?)<\/title>/is', $html);

        $description = $this->meta($html, 'og:description')
            ?? $this->meta($html, 'description', false);

        $image = $this->meta($html, 'og:image');

        return [
            'name' => $this->text($title ?? ''),
            'source_name' => $this->sourceName($html, $url, null),
            'description' => $this->nullableText($description),
            'servings' => null,
            'tags' => [],
            'instructions' => [],
            'image' => $image ? UrlGuard::absolute($this->text($image), $url) : null,
            'source_url' => $url !== '' ? $url : null,
            'ingredients' => [],
            'warning' => 'No structured recipe data was found on that page. Fill in the ingredients and steps below.',
        ];
    }

    /**
     * Parse ingredient lines into structured rows.
     *
     * @return array<int, array{name: string, quantity: float, unit: string|null, notes: string|null}>
     */
    protected function ingredients(mixed $value): array
    {
        $lines = is_array($value) ? $value : [$value];
        $rows = [];

        foreach ($lines as $line) {
            if (! is_string($line)) {
                continue;
            }

            $text = $this->text($line);

            if ($text === '') {
                continue;
            }

            $rows[] = $this->parser->parse($text);
        }

        return $rows;
    }

    /**
     * Flatten any of the instruction shapes schema.org allows into steps.
     *
     * @return array<int, string>
     */
    protected function instructions(mixed $value): array
    {
        if (is_string($value)) {
            return $this->splitText($value);
        }

        if (! is_array($value)) {
            return [];
        }

        $steps = [];

        foreach ($value as $item) {
            if (is_string($item)) {
                $steps[] = $item;

                continue;
            }

            if (! is_array($item)) {
                continue;
            }

            if (isset($item['itemListElement'])) {
                $steps = array_merge($steps, $this->instructions($item['itemListElement']));

                continue;
            }

            if (isset($item['text'])) {
                $steps[] = is_array($item['text']) ? '' : (string) $item['text'];

                continue;
            }

            if (isset($item['name']) && is_string($item['name'])) {
                $steps[] = $item['name'];
            }
        }

        return collect($steps)
            ->map(fn ($step) => $this->text($step))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Split a multi-line instruction blob into ordered steps.
     *
     * @return array<int, string>
     */
    protected function splitText(string $text): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $text) ?: [])
            ->map(fn ($line) => $this->text($line))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Pull tags out of keywords, category, and cuisine fields.
     *
     * @return array<int, string>
     */
    protected function tags(array $schema): array
    {
        $raw = [];

        foreach (['keywords', 'recipeCategory', 'recipeCuisine'] as $key) {
            $value = $schema[$key] ?? null;

            if (is_string($value)) {
                $raw[] = $value;

                continue;
            }

            if (is_array($value)) {
                foreach ($value as $item) {
                    if (is_string($item)) {
                        $raw[] = $item;
                    }
                }
            }
        }

        return collect($raw)
            ->flatMap(fn (string $value) => explode(',', $value))
            ->map(fn (string $tag) => $this->text($tag))
            ->filter()
            ->unique(fn (string $tag) => strtolower($tag))
            ->take(10)
            ->values()
            ->all();
    }

    /**
     * Read a servings count from the various recipeYield shapes.
     */
    protected function servings(mixed $yield): ?int
    {
        $value = is_array($yield) ? reset($yield) : $yield;

        if (is_int($value) || is_float($value)) {
            return (int) $value;
        }

        if (is_string($value) && preg_match('/\d+/', $value, $matches)) {
            return (int) $matches[0];
        }

        return null;
    }

    /**
     * Resolve the recipe image into an absolute URL.
     */
    protected function image(mixed $value, string $base): ?string
    {
        if (is_array($value)) {
            if (isset($value['url']) && is_string($value['url'])) {
                $value = $value['url'];
            } elseif (isset($value[0])) {
                return $this->image($value[0], $base);
            } else {
                return null;
            }
        }

        if (! is_string($value)) {
            return null;
        }

        return UrlGuard::absolute($this->text($value), $base);
    }

    /**
     * Derive a human-readable source label from og:site_name, JSON-LD publisher,
     * or the page hostname.
     */
    protected function sourceName(string $html, string $url, ?array $schema = null): ?string
    {
        $name = $this->text($this->meta($html, 'og:site_name'));

        if ($name === '' && $schema !== null) {
            $publisher = $schema['publisher'] ?? null;

            if (is_string($publisher)) {
                $name = $this->text($publisher);
            } elseif (is_array($publisher)) {
                $name = $this->text($publisher['name'] ?? null);
            }
        }

        if ($name === '') {
            $host = parse_url($url, PHP_URL_HOST);

            if (is_string($host) && $host !== '') {
                $name = $this->text(preg_replace('/^www\./i', '', $host) ?? $host);
            }
        }

        return $name === '' ? null : mb_substr($name, 0, 120);
    }

    /**
     * Try to extract an http(s) canonical or og:url URL from raw HTML.
     */
    protected function extractPageUrl(string $html): string
    {
        $candidates = [
            $this->meta($html, 'og:url'),
            $this->firstMatch('/<link[^>]+rel=["\']canonical["\'][^>]+href=["\']([^"\']+)["\']/i', $html),
            $this->firstMatch('/<link[^>]+href=["\']([^"\']+)["\'][^>]+rel=["\']canonical["\']/i', $html),
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && filter_var($candidate, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $candidate)) {
                return $candidate;
            }
        }

        return '';
    }

    /**
     * Read an OpenGraph/meta tag value, using the `property` attribute when set.
     */
    protected function meta(string $html, string $key, bool $property = true): ?string
    {
        $attribute = $property ? 'property' : 'name';
        $pattern = '/<meta[^>]+'.$attribute.'=["\']'.preg_quote($key, '/').'["\'][^>]+content=["\']([^"\']+)["\']/i';

        return $this->firstMatch($pattern, $html);
    }

    /**
     * Return the first capture group of a regex, decoded.
     */
    protected function firstMatch(string $pattern, string $html): ?string
    {
        if (! preg_match($pattern, $html, $matches)) {
            return null;
        }

        $value = $this->text($matches[1]);

        return $value === '' ? null : $value;
    }

    /**
     * Strip markup and decode entities from a value.
     */
    protected function text(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $decoded = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $decoded) ?? $decoded);
    }

    /**
     * Text, or null when it is empty.
     */
    protected function nullableText(mixed $value): ?string
    {
        $text = $this->text($value);

        return $text === '' ? null : $text;
    }
}
