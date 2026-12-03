<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'parent_id' => ['nullable', 'exists:categories,id'],
        ]);

        Category::firstOrCreate(
            ['name' => trim($data['name'])],
            ['parent_id' => $data['parent_id'] ?? null],
        );

        return back()->with('status', 'Category added.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'parent_id' => ['nullable', 'exists:categories,id', Rule::notIn([$category->id])],
        ]);

        $payload = ['name' => trim($data['name'])];

        if ($request->has('parent_id')) {
            $payload['parent_id'] = $data['parent_id'];
        }

        $category->update($payload);

        return redirect()->route('settings.index')->with('status', 'Category updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        // Null out references (migration configured nullOnDelete).
        $category->delete();

        return redirect()->route('settings.index')->with('status', 'Category removed.');
    }
}
