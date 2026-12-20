<?php

namespace App\Http\Controllers;

use App\Exceptions\RecipeImportException;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\User;
use App\Services\RecipeImportService;
use App\Services\RecipeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\View;

class RecipeImportController extends Controller
{
    public function __construct(
        protected RecipeImportService $importer,
        protected RecipeService $recipes,
    ) {
    }

    public function create(): View
    {
        return view('recipes.import');
    }

    /**
     * Fetch the page (or parse pasted HTML) and show the recipe draft for
     * review before anything is saved.
     */
    public function preview(Request $request): View|RedirectResponse
    {
        if ($request->input('mode') === 'html') {
            $data = $request->validate([
                'html' => ['required', 'string'],
                'source_url' => ['nullable', 'string', 'max:2048'],
            ]);

            try {
                $draft = $this->importer->previewHtml($data['html'], $data['source_url'] ?? null);
            } catch (RecipeImportException $exception) {
                return back()->withInput()->withErrors(['html' => $exception->getMessage()]);
            }
        } else {
            $data = $request->validate([
                'url' => ['required', 'string', 'max:2048'],
            ]);

            try {
                $draft = $this->importer->preview($data['url']);
            } catch (RecipeImportException $exception) {
                return back()->withInput()->withErrors(['url' => $exception->getMessage()]);
            }
        }

        return view('recipes.import-preview', [
            'draft' => $draft,
            'recipe' => new Recipe([
                'name' => $draft['name'],
                'source_name' => $draft['source_name'] ?? null,
                'source_url' => $draft['source_url'] ?? null,
                'description' => $draft['description'],
                'servings' => $draft['servings'],
                'instructions' => $draft['instructions'],
                'tags' => $draft['tags'],
            ]),
            'existingVersions' => $this->findExistingVersions($request->user(), $draft['name'] ?? ''),
            'ingredients' => collect($draft['ingredients']),
            'ingredientNames' => Ingredient::orderBy('name')->pluck('name'),
        ]);
    }

    /**
     * Save the reviewed draft as a normal recipe. When validation fails the
     * preview is re-rendered with the user's edits instead of redirecting,
     * because the preview itself is only reachable via POST.
     */
    public function store(Request $request): View|RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:190'],
            'source_name' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'servings' => ['nullable', 'integer', 'min:1'],
            'instructions' => ['nullable', 'string'],
            'tags' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'max:10240'],
            'ingredients' => ['nullable', 'array'],
            'ingredients.*.name' => ['required', 'string', 'max:190'],
            'ingredients.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'ingredients.*.unit' => ['nullable', 'string', 'max:20'],
            'ingredients.*.notes' => ['nullable', 'string', 'max:500'],
            'source_url' => ['nullable', 'url:http,https', 'max:2048'],
            'remote_image_url' => ['nullable', 'string', 'max:2048'],
            'use_remote_image' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->failedPreview($request, $validator->errors()->messages());
        }

        $data = $validator->validated();

        $data['image'] = $request->file('image');

        if (! $request->boolean('use_remote_image') || empty($data['remote_image_url'])) {
            $data['remote_image_url'] = null;
        }

        $recipe = $this->recipes->create($data, $request->user());

        return redirect()
            ->route('recipes.show', $recipe)
            ->with('status', 'Recipe imported. Review the ingredients and availability below.');
    }

    /**
     * Re-render the review page so a failed save does not lose the draft.
     *
     * @param  array<string, array<int, string>>  $messages
     */
    protected function failedPreview(Request $request, array $messages): View
    {
        $ingredients = collect($request->input('ingredients', []))
            ->filter(fn ($row) => is_array($row))
            ->values();

        $instructions = collect(preg_split('/\r\n|\r|\n/', (string) $request->input('instructions')) ?: [])
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();

        $draft = [
            'name' => (string) $request->input('name'),
            'source_name' => $request->input('source_name'),
            'description' => $request->input('description'),
            'servings' => $request->input('servings'),
            'tags' => $this->tagList((string) $request->input('tags')),
            'instructions' => $instructions,
            'image' => $request->input('remote_image_url'),
            'source_url' => (string) $request->input('source_url'),
            'ingredients' => $ingredients->all(),
            'warning' => 'Review the highlighted fields before saving.',
        ];

        return view('recipes.import-preview', [
            'draft' => $draft,
            'recipe' => new Recipe([
                'name' => $draft['name'],
                'source_name' => $draft['source_name'],
                'source_url' => $draft['source_url'],
                'description' => $draft['description'],
                'servings' => $draft['servings'],
                'instructions' => $instructions,
                'tags' => $draft['tags'],
            ]),
            'existingVersions' => $this->findExistingVersions($request->user(), (string) $request->input('name')),
            'ingredients' => $ingredients,
            'ingredientNames' => Ingredient::orderBy('name')->pluck('name'),
        ])->with('errors', (new ViewErrorBag)->put('default', new MessageBag($messages)));
    }

    /**
     * Find any existing user recipes matching this recipe name (case-insensitive).
     */
    protected function findExistingVersions(User $user, string $name): Collection
    {
        $trimmed = trim($name);

        if ($trimmed === '') {
            return collect();
        }

        return $user->recipes()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($trimmed)])
            ->orderBy('source_name')
            ->get(['id', 'name', 'source_name']);
    }

    /**
     * Split a comma-separated tag string into a list.
     *
     * @return array<int, string>
     */
    protected function tagList(string $tags): array
    {
        return collect(explode(',', $tags))
            ->map(fn (string $tag) => trim($tag))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
