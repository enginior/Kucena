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
        $items = InventoryItem::query()
            ->with(['ingredient.category', 'product.ingredient', 'product.category'])
            ->where('user_id', $request->user()->id)
            ->when(
                $request->filled('filter'),
                fn ($q) => $q->where(fn ($q) => $q->whereHas('ingredient', fn ($i) => $i->where('name', 'like', '%'.$request->get('filter').'%'))
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', '%'.$request->get('filter').'%')))
            )
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('inventory.index', [
            'items' => $items,
            'categories' => Category::orderBy('name')->get(),
            'ingredients' => Ingredient::orderBy('name')->get(),
            'products' => Product::with('ingredient')->orderBy('name')->get(),
            'expiringCount' => $this->inventory->expiringSoon($request->user(), 7)->count(),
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

        $this->inventory->add($data, $request->user());

        return back()->with('status', 'Item added to inventory.');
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
