<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ingredient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IngredientController extends Controller
{
    public function index(Request $request): View
    {
        $ingredients = Ingredient::query()
            ->with('category')
            ->when(
                $request->filled('q'),
                fn ($q) => $q->where('name', 'like', '%'.$request->get('q').'%')
            )
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();

        return view('inventory.ingredients.index', [
            'ingredients' => $ingredients,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'unit' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        Ingredient::firstOrCreate(
            ['name' => trim($data['name'])],
            $data
        );

        return back()->with('status', 'Ingredient added.');
    }

    public function update(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'unit' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $ingredient->update($data);

        return redirect()->route('inventory.ingredients.index')->with('status', 'Ingredient updated.');
    }

    public function destroy(Ingredient $ingredient): RedirectResponse
    {
        $ingredient->delete();

        return redirect()->route('inventory.ingredients.index')->with('status', 'Ingredient removed.');
    }
}
