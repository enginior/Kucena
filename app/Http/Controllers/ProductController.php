<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $products = Product::query()
            ->with(['ingredient', 'category'])
            ->when(
                $search !== '',
                fn ($q) => $q->where(fn ($query) => $query
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('brand', 'like', '%'.$search.'%')
                    ->orWhere('barcode', 'like', '%'.$search.'%'))
            )
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();

        return view('inventory.products.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
            'ingredients' => Ingredient::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'brand' => ['nullable', 'string', 'max:190'],
            'barcode' => ['nullable', 'string', 'max:50'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'package_size' => ['nullable', 'string', 'max:50'],
            'ingredient_id' => ['nullable', 'exists:ingredients,id'],
        ]);

        Product::create([
            'name' => trim($data['name']),
            'brand' => $data['brand'] ?? null,
            'barcode' => $data['barcode'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'package_size' => $data['package_size'] ?? null,
            'ingredient_id' => $data['ingredient_id'] ?? null,
        ]);

        return back()->with('status', 'Product added.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'brand' => ['nullable', 'string', 'max:190'],
            'barcode' => ['nullable', 'string', 'max:50'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'package_size' => ['nullable', 'string', 'max:50'],
            'ingredient_id' => ['nullable', 'exists:ingredients,id'],
        ]);

        $product->update($data);

        return redirect()->route('inventory.products.index')->with('status', 'Product updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('inventory.products.index')->with('status', 'Product removed.');
    }
}
