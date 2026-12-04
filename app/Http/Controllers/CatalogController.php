<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(): View
    {
        $products = Product::query()
            ->with(['category:id,name', 'suppliers:id,name'])
            ->orderByDesc('id')
            ->paginate(10);

        return view('catalog.index', compact('products'));
    }

    public function create(): View
    {
        return view('catalog.create', [
            'product' => new Product,
            'categories' => Category::query()->orderBy('name')->get(),
            'suppliers' => Supplier::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $validated = $request->validate([
            'sku' => ['required', 'string', 'min:3', 'max:50', 'unique:products,sku'],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'supplier_ids' => ['nullable', 'array'],
            'supplier_ids.*' => ['integer', 'distinct', 'exists:suppliers,id'],
        ]);

        $supplierIds = $validated['supplier_ids'] ?? [];
        unset($validated['supplier_ids']);
        $validated['user_id'] = $request->user()->id;

        DB::transaction(function () use ($validated, $supplierIds): void {
            $product = Product::create($validated);
            $product->suppliers()->sync($supplierIds);
        });

        return redirect()
            ->route('catalog.index')
            ->with('success', 'Товар успішно створено.');
    }

    public function show(Product $catalog): View
    {
        $catalog->load(['category:id,name', 'suppliers:id,name']);

        return view('catalog.show', ['product' => $catalog]);
    }

    public function edit(Product $catalog): View
    {
        $this->authorize('update', $catalog);
        $catalog->load('suppliers:id,name');

        return view('catalog.edit', [
            'product' => $catalog,
            'categories' => Category::query()->orderBy('name')->get(),
            'suppliers' => Supplier::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $catalog): RedirectResponse
    {
        $this->authorize('update', $catalog);

        $validated = $request->validate([
            'sku' => [
                'required',
                'string',
                'min:3',
                'max:50',
                Rule::unique('products', 'sku')->ignore($catalog->id),
            ],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'supplier_ids' => ['nullable', 'array'],
            'supplier_ids.*' => ['integer', 'distinct', 'exists:suppliers,id'],
        ]);

        $supplierIds = $validated['supplier_ids'] ?? [];
        unset($validated['supplier_ids']);

        DB::transaction(function () use ($catalog, $validated, $supplierIds): void {
            $catalog->update($validated);
            $catalog->suppliers()->sync($supplierIds);
        });

        return redirect()
            ->route('catalog.index')
            ->with('success', 'Товар успішно оновлено.');
    }

    public function destroy(Product $catalog): RedirectResponse
    {
        $this->authorize('delete', $catalog);
        $catalog->delete();

        return redirect()
            ->route('catalog.index')
            ->with('success', 'Товар успішно видалено.');
    }
}
