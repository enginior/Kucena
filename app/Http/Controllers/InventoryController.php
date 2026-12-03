<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(protected InventoryService $inventory) {}

    public function index(Request $request): View
    {
        $stock = in_array($request->query('stock'), ['in', 'out'], true)
            ? $request->query('stock')
            : 'all';

        $location = array_key_exists((string) $request->query('location'), InventoryItem::LOCATIONS)
            ? (string) $request->query('location')
            : null;

        $categoryId = $request->filled('category_id') ? (int) $request->query('category_id') : null;
        $categoryIds = $categoryId
            ? Category::where('id', $categoryId)->orWhere('parent_id', $categoryId)->pluck('id')
            : null;

        $items = InventoryItem::query()
            ->with(['ingredient.category', 'product.ingredient', 'product.category'])
            ->where('user_id', $request->user()->id)
            ->when(
                $request->filled('filter'),
                fn ($q) => $q->where(fn ($q) => $q->whereHas('ingredient', fn ($i) => $i->where('name', 'like', '%'.$request->get('filter').'%'))
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', '%'.$request->get('filter').'%')))
            )
            ->when($stock === 'in', fn ($q) => $q->where('quantity', '>', 0))
            ->when($stock === 'out', fn ($q) => $q->where('quantity', '<=', 0))
            ->when($location, fn ($q) => $q->where('location', $location))
            ->when($categoryIds && $categoryIds->isNotEmpty(), function ($q) use ($categoryIds) {
                $q->where(function ($cq) use ($categoryIds) {
                    $cq->whereHas('ingredient', fn ($i) => $i->whereIn('category_id', $categoryIds))
                        ->orWhereHas('product', fn ($p) => $p
                            ->whereIn('category_id', $categoryIds)
                            ->orWhereHas('ingredient', fn ($pi) => $pi->whereIn('category_id', $categoryIds)));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('inventory.index', [
            'items' => $items,
            'categories' => Category::orderBy('name')->get(),
            'ingredients' => Ingredient::orderBy('name')->get(),
            'products' => Product::with('ingredient')->orderBy('name')->get(),
            'expiringCount' => $this->inventory->expiringSoon($request->user(), 7)->count(),
            'stock' => $stock,
            'location' => $location,
            'locations' => InventoryItem::LOCATIONS,
            'selectedCategoryId' => $categoryId,
        ]);
    }

    /**
     * Dashboard of stock that is expired or about to expire.
     */
    public function expiring(Request $request): View
    {
        $days = (int) $request->query('days', 7);

        if (! in_array($days, [3, 7, 14, 30], true)) {
            $days = 7;
        }

        return view('inventory.expiring', [
            'items' => $this->inventory->expiringSoon($request->user(), $days),
            'days' => $days,
        ]);
    }

    /**
     * History of stock movements: added, adjusted, removed, and cooked.
     */
    public function history(Request $request): View
    {
        $type = (string) $request->query('type', 'all');

        if (! in_array($type, InventoryMovement::TYPES, true)) {
            $type = 'all';
        }

        $movements = InventoryMovement::query()
            ->where('user_id', $request->user()->id)
            ->with(['ingredient', 'product', 'recipe'])
            ->when($type !== 'all', fn ($q) => $q->where('type', $type))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('inventory.history', [
            'movements' => $movements,
            'type' => $type,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $rules = [
            'type' => ['required', 'in:ingredient,product'],
            'quantity' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:20'],
            'location' => ['nullable', 'in:pantry,fridge,freezer'],
            'expiration_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'image' => ['nullable', 'image', 'max:10240'],
        ];

        $quickCreate = $request->boolean('quick_create');

        if ($request->input('type') === 'product') {
            if ($quickCreate) {
                $rules['product_name'] = ['required', 'string', 'max:190'];
                $rules['brand'] = ['nullable', 'string', 'max:190'];
                $rules['barcode'] = ['nullable', 'string', 'max:50'];
                $rules['package_size'] = ['nullable', 'string', 'max:50'];
                $rules['ingredient_id'] = ['nullable', 'exists:ingredients,id'];
                $rules['name'] = ['nullable', 'string', 'max:190'];
            } else {
                $rules['product_id'] = ['required', 'exists:products,id'];
            }
        } elseif ($quickCreate) {
            $rules['name'] = ['required', 'string', 'max:190'];
        } else {
            $rules['ingredient_id'] = ['required', 'exists:ingredients,id'];
        }

        $data = $request->validate($rules);
        $data['image'] = $request->file('image');

        $this->inventory->add($data, $request->user());

        return back()->with('status', 'Item added to inventory.');
    }

    public function adjust(Request $request, InventoryItem $item): RedirectResponse
    {
        if ($item->user_id !== $request->user()->id) {
            abort(403);
        }

        $data = $request->validate([
            'delta' => ['required', 'numeric', 'not_in:0'],
        ]);

        $this->inventory->adjustQuantity($item, (float) $data['delta']);

        return back()->with('status', 'Quantity updated.');
    }

    public function edit(Request $request, InventoryItem $item): View|RedirectResponse
    {
        if ($item->user_id !== $request->user()->id) {
            abort(403);
        }

        $item->load(['ingredient', 'product']);

        return view('inventory.edit', [
            'item' => $item,
            'categories' => Category::orderBy('name')->get(),
            'ingredients' => Ingredient::orderBy('name')->get(),
            'products' => Product::with('ingredient')->orderBy('name')->get(),
            'locations' => InventoryItem::LOCATIONS,
        ]);
    }

    public function update(Request $request, InventoryItem $item): RedirectResponse
    {
        if ($item->user_id !== $request->user()->id) {
            abort(403);
        }

        $rules = [
            'type' => ['required', 'in:ingredient,product'],
            'quantity' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:20'],
            'location' => ['nullable', 'in:pantry,fridge,freezer'],
            'expiration_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'image' => ['nullable', 'image', 'max:10240'],
        ];

        if ($request->input('type') === 'product') {
            $rules['product_id'] = ['required', 'exists:products,id'];
        } else {
            $rules['ingredient_id'] = ['required', 'exists:ingredients,id'];
        }

        $data = $request->validate($rules);
        $data['image'] = $request->file('image');

        $this->inventory->update($item, $data);

        return redirect()->route('inventory.index')->with('status', 'Inventory item updated.');
    }

    public function destroy(Request $request, InventoryItem $item): RedirectResponse
    {
        if ($item->user_id !== $request->user()->id) {
            abort(403);
        }

        $this->inventory->remove($item);

        return redirect()->route('inventory.index')->with('status', 'Item removed from inventory.');
    }
}
