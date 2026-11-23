<?php

namespace App\Http\Controllers;

use App\Models\MealPlan;
use App\Models\Recipe;
use App\Services\RecipeAvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MealPlanController extends Controller
{
    public function __construct(protected RecipeAvailabilityService $availability)
    {
    }

    public function index(Request $request): View
    {
        $weekStart = Carbon::parse($request->query('week', today()))
            ->startOfWeek(Carbon::MONDAY);

        $days = collect(range(0, 6))->map(fn ($i) => $weekStart->copy()->addDays($i));

        $plans = $request->user()
            ->mealPlans()
            ->whereBetween('meal_date', [$days->first(), $days->last()])
            ->with('recipe.recipeIngredients.ingredient')
            ->get();

        $recipes = $request->user()
            ->recipes()
            ->with('recipeIngredients.ingredient')
            ->orderBy('name')
            ->get();

        $availability = $this->availabilityMap($recipes);

        return view('meal-plan.index', [
            'days' => $days,
            'plans' => $plans,
            'recipes' => $recipes,
            'availability' => $availability,
            'weekStart' => $weekStart,
            'prevWeek' => $weekStart->copy()->subWeek(),
            'nextWeek' => $weekStart->copy()->addWeek(),
            'isCurrentWeek' => $weekStart->isSameDay(today()->startOfWeek(Carbon::MONDAY)),
            'today' => today(),
        ]);
    }

    /**
     * Assign a recipe to a date + meal-type slot. Replaces any recipe already
     * occupying that slot, so it doubles as the "change recipe" action.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'recipe_id' => ['required', 'exists:recipes,id'],
            'meal_date' => ['required', 'date'],
            'meal_type' => ['required', 'in:breakfast,lunch,dinner'],
        ]);

        $plan = $request->user()->mealPlans()
            ->whereDate('meal_date', $data['meal_date'])
            ->where('meal_type', $data['meal_type'])
            ->first();

        $recipe = Recipe::find($data['recipe_id']);
        if ($recipe->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($plan) {
            $plan->update(['recipe_id' => $data['recipe_id']]);
        } else {
            $request->user()->mealPlans()->create($data);
        }

        return redirect()->back()->with('status', 'Meal assigned.');
    }

    public function destroy(Request $request, MealPlan $plan): RedirectResponse
    {
        if ($plan->user_id !== $request->user()->id) {
            abort(403);
        }

        $plan->delete();

        return redirect()->back()->with('status', 'Meal removed.');
    }

    /**
     * Build a recipe_id => availability summary map, computing each recipe once
     * and reusing it for planned slots and the picker.
     */
    protected function availabilityMap($recipes): array
    {
        $map = [];

        foreach ($recipes as $recipe) {
            $summary = $this->availability->summarize($recipe);
            $map[$recipe->id] = [
                'available_count' => $summary['available_count'],
                'total' => $summary['total'],
                'ready' => $summary['available_count'] === $summary['total'],
            ];
        }

        return $map;
    }
}
