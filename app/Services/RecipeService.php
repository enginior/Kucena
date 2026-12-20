<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Http\UploadedFile;

class RecipeService
{
    public function __construct(protected ImageService $images)
    {
    }

    /**
     * Create a recipe with its ingredients, ordered instructions, tags, and
     * optional image. Ingredients are resolved by name (created if missing).
     */
    public function create(array $data, User $user): Recipe
    {
        $recipe = $user->recipes()->create([
            'name' => $data['name'],
            'source_name' => $this->nullableTrimmed($data['source_name'] ?? null),
            'source_url' => $this->nullableTrimmed($data['source_url'] ?? null),
            'description' => $data['description'] ?? null,
            'servings' => $data['servings'] ?? null,
            'instructions' => $this->instructions($data['instructions'] ?? null),
            'tags' => $this->tags($data['tags'] ?? null),
            'image' => $this->storeImage($data['image'] ?? null, $data['remote_image_url'] ?? null),
        ]);

        $this->syncIngredients($recipe, $data['ingredients'] ?? []);

        return $recipe;
    }

    /**
     * Update a recipe and its relations. Replaces the image only when a new
     * file is uploaded.
     */
    public function update(Recipe $recipe, array $data): Recipe
    {
        $fields = [
            'name' => $data['name'],
            'source_name' => $this->nullableTrimmed($data['source_name'] ?? null),
            'source_url' => $this->nullableTrimmed($data['source_url'] ?? null),
            'description' => $data['description'] ?? null,
            'servings' => $data['servings'] ?? null,
            'instructions' => $this->instructions($data['instructions'] ?? null),
            'tags' => $this->tags($data['tags'] ?? null),
        ];

        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            $this->images->delete($recipe->image);
            $fields['image'] = $this->storeImage($data['image']);
        }

        $recipe->update($fields);
        $this->syncIngredients($recipe, $data['ingredients'] ?? []);

        return $recipe;
    }

    /**
     * Delete a recipe and its stored image.
     */
    public function remove(Recipe $recipe): void
    {
        $this->images->delete($recipe->image);
        $recipe->delete();
    }

    /**
     * Replace a recipe's ingredient rows.
     */
    protected function syncIngredients(Recipe $recipe, array $rows): void
    {
        $recipe->recipeIngredients()->delete();

        foreach (array_values($rows) as $row) {
            $name = trim($row['name'] ?? '');
            if ($name === '') {
                continue;
            }

            $ingredient = Ingredient::findOrCreateByName($name);

            $recipe->recipeIngredients()->create([
                'ingredient_id' => $ingredient->id,
                'quantity' => (float) ($row['quantity'] ?? 0),
                'unit' => $row['unit'] ?? null,
                'notes' => $row['notes'] ?? null,
            ]);
        }
    }

    /**
     * Parse instructions (one per line) into an ordered array.
     */
    protected function instructions(?string $raw): array
    {
        return collect(explode("\n", (string) $raw))
            ->map(fn ($line) => trim($line))
            ->reject(fn ($line) => $line === '')
            ->values()
            ->all();
    }

    /**
     * Parse a comma-separated tag string into an array.
     */
    protected function tags(?string $raw): array
    {
        return collect(explode(',', (string) $raw))
            ->map(fn ($tag) => trim($tag))
            ->reject(fn ($tag) => $tag === '')
            ->values()
            ->all();
    }

    protected function nullableTrimmed(?string $value): ?string
    {
        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * Store an uploaded image and return its storage path (or null). When an
     * import supplies a remote image URL, that image is downloaded instead.
     */
    protected function storeImage(mixed $image, ?string $remoteUrl = null): ?string
    {
        if ($image instanceof UploadedFile) {
            return $this->images->store($image, 'recipes');
        }

        if (is_string($remoteUrl) && $remoteUrl !== '') {
            return $this->images->storeRemote($remoteUrl, 'recipes');
        }

        return $image === null ? null : (string) $image;
    }
}
