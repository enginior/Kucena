<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
        ]);

        Category::firstOrCreate(['name' => trim($data['name'])]);

        return back()->with('status', 'Category added.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
        ]);

        $category->update($data);

        return redirect()->route('settings.index')->with('status', 'Category updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        // Null out references (migration configured nullOnDelete).
        $category->delete();

        return redirect()->route('settings.index')->with('status', 'Category removed.');
    }
}
