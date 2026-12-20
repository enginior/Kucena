<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Recipe;
use App\Services\CookService;
use App\Services\RecipeAvailabilityService;
use App\Services\RecipeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\View\View;

class RecipeController extends Controller
{
    public function __construct(
        protected RecipeService $recipes,
        protected RecipeAvailabilityService $availability,
    ) {
    }

    public function index(Request $request): View
    {
        $filter = in_array($request->query('filter'), ['suggested', 'ready', 'almost', 'favorites'], true)
            ? $request->query('filter')
            : 'all';
        $search = trim((string) $request->query('q'));

        $recipes = $request->user()
            ->recipes()
            ->withCount('recipeIngredients')
            ->when($filter === 'favorites', fn ($query) => $query->where('is_favorite', true))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('source_name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('tags', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->orderBy('source_name')
            ->get();

        $statuses = $this->availability->statuses($recipes, $request->user());
        $suggestions = [];

        if ($filter === 'suggested') {
            $suggestions = $this->availability->suggestions($recipes, $request->user());
            $byId = $recipes->keyBy('id');
            $recipes = collect(array_keys($suggestions))
                ->map(fn (int $id) => $byId->get($id))
                ->filter()
                ->values();
        } elseif (in_array($filter, ['ready', 'almost'], true)) {
            $recipes = $recipes->filter(
                fn (Recipe $recipe) => ($statuses[$recipe->id] ?? 'unknown') === $filter
            )->values();
        }

        $perPage = 12;
        $page = Paginator::resolveCurrentPage();
        $recipes = new LengthAwarePaginator(
            $recipes->forPage($page, $perPage)->values(),
            $recipes->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath(), 'query' => $request->query()]
        );

        return view('recipes.index', compact('recipes', 'filter', 'statuses', 'suggestions'));
    }

    public function create(): View
    {
        return view('recipes.create', [
            'ingredientNames' => Ingredient::orderBy('name')->pluck('name'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'source_name' => ['nullable', 'string', 'max:120'],
            'source_url' => ['nullable', 'url:http,https', 'max:2048'],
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
        ]);

        $data['image'] = $request->file('image');
        $this->recipes->create($data, $request->user());

        return redirect()->route('recipes.index')->with('status', 'Recipe created.');
    }

    public function show(Request $request, Recipe $recipe): View|RedirectResponse
    {
        if ($recipe->user_id !== $request->user()->id) {
            abort(403);
        }

        $recipe->load(['recipeIngredients.ingredient', 'latestCookedEntry']);
        $recipe->loadCount('cookedEntries');
        $availability = $this->availability->summarize($recipe, $request->user());

        return view('recipes.show', compact('recipe', 'availability'));
    }

    /**
     * Mark a recipe as cooked, optionally deducting its ingredients from
     * inventory. The deduction is opt-in so the log can be used on its own.
     */
    public function cook(Request $request, Recipe $recipe, CookService $cook): RedirectResponse
    {
        if ($recipe->user_id !== $request->user()->id) {
            abort(403);
        }

        $request->validate([
            'deduct' => ['nullable', 'boolean'],
            'scale' => ['nullable', 'numeric', 'min:0.25', 'max:20'],
            'redirect_back' => ['nullable', 'boolean'],
        ]);

        $scale = (float) ($request->input('scale') ?: 1.0);
        $result = $cook->cook($recipe, $request->user(), $request->boolean('deduct'), $scale);

        $message = 'Logged "'.$recipe->name.'" as cooked.';

        if ($result['deducted']) {
            $message .= $result['lines'] === []
                ? ''
                : ' Ingredients deducted from inventory.';
        }

        $redirect = $request->boolean('redirect_back')
            ? redirect()->back()->with('status', $message)
            : redirect()->route('recipes.show', $recipe)->with('status', $message);

        if ($result['shortages'] !== []) {
            $parts = collect($result['shortages'])
                ->map(fn (array $shortage) => sprintf(
                    '%s (%s %s short)',
                    $shortage['name'],
                    $shortage['missing'],
                    $shortage['unit'] ?? 'unit',
                ))
                ->implode(', ');

            $redirect->with('warning', 'Stock was not enough for: '.$parts.'.');
        } elseif ($result['manual'] !== []) {
            $redirect->with('warning', 'Not deducted because the unit needs review: '.implode(', ', $result['manual']).'.');
        }

        return $redirect;
    }

    public function edit(Request $request, Recipe $recipe): View|RedirectResponse
    {
        if ($recipe->user_id !== $request->user()->id) {
            abort(403);
        }

        $recipe->load('recipeIngredients.ingredient');
        $ingredientNames = Ingredient::orderBy('name')->pluck('name');

        return view('recipes.edit', compact('recipe', 'ingredientNames'));
    }

    public function update(Request $request, Recipe $recipe): RedirectResponse
    {
        if ($recipe->user_id !== $request->user()->id) {
            abort(403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'source_name' => ['nullable', 'string', 'max:120'],
            'source_url' => ['nullable', 'url:http,https', 'max:2048'],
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
        ]);

        $data['image'] = $request->file('image');
        $this->recipes->update($recipe, $data);

        return redirect()->route('recipes.show', $recipe)->with('status', 'Recipe updated.');
    }

    public function destroy(Request $request, Recipe $recipe): RedirectResponse
    {
        if ($recipe->user_id !== $request->user()->id) {
            abort(403);
        }

        $this->recipes->remove($recipe);

        return redirect()->route('recipes.index')->with('status', 'Recipe removed.');
    }

    /**
     * Toggle whether a recipe is marked as a favorite.
     */
    public function toggleFavorite(Request $request, Recipe $recipe): RedirectResponse
    {
        if ($recipe->user_id !== $request->user()->id) {
            abort(403);
        }

        $recipe->update(['is_favorite' => ! $recipe->is_favorite]);

        return back()->with(
            'status',
            $recipe->is_favorite ? 'Added to favorites.' : 'Removed from favorites.',
        );
    }
}
