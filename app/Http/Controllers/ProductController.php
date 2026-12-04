<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        $items = Product::query()
            ->with(['category:id,name', 'suppliers:id,name'])
            ->get()
            ->map(fn (Product $product): array => $this->toArray($product));

        return response()->json([
            'status' => 'success',
            'count' => $items->count(),
            'data' => $items,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sku' => ['required', 'string', 'min:3', 'max:50', 'unique:products,sku'],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'category' => ['required', 'string', 'min:2', 'max:100'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'supplier_ids' => ['sometimes', 'array'],
            'supplier_ids.*' => ['integer', 'distinct', 'exists:suppliers,id'],
        ]);

        $category = Category::firstOrCreate(['name' => $validated['category']]);
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => $validated['sku'],
            'name' => $validated['name'],
            'price' => $validated['price'],
            'stock_quantity' => $validated['stock_quantity'],
        ]);
        $product->suppliers()->sync($validated['supplier_ids'] ?? []);
        $product->load(['category:id,name', 'suppliers:id,name']);

        return response()->json([
            'status' => 'created',
            'data' => $this->toArray($product),
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $product = Product::query()
            ->with(['category:id,name', 'suppliers:id,name'])
            ->find((int) $id);

        if ($product === null) {
            return $this->notFound();
        }

        return response()->json([
            'status' => 'success',
            'data' => $this->toArray($product),
        ], 200);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $product = Product::find((int) $id);

        if ($product === null) {
            return $this->notFound();
        }

        $validated = $request->validate([
            'sku' => ['sometimes', 'required', 'string', 'min:3', 'max:50', 'unique:products,sku,'.$product->id],
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:255'],
            'category' => ['sometimes', 'required', 'string', 'min:2', 'max:100'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'stock_quantity' => ['sometimes', 'required', 'integer', 'min:0'],
            'supplier_ids' => ['sometimes', 'array'],
            'supplier_ids.*' => ['integer', 'distinct', 'exists:suppliers,id'],
        ]);

        if (array_key_exists('category', $validated)) {
            $validated['category_id'] = Category::firstOrCreate([
                'name' => $validated['category'],
            ])->id;
            unset($validated['category']);
        }

        $supplierIds = $validated['supplier_ids'] ?? null;
        unset($validated['supplier_ids']);

        $product->update($validated);

        if ($supplierIds !== null) {
            $product->suppliers()->sync($supplierIds);
        }

        $product->load(['category:id,name', 'suppliers:id,name']);

        return response()->json([
            'status' => 'updated',
            'data' => $this->toArray($product),
        ], 200);
    }

    public function destroy(string $id): JsonResponse
    {
        $product = Product::find((int) $id);

        if ($product === null) {
            return $this->notFound();
        }

        $product->delete();

        return response()->json([
            'status' => 'deleted',
        ], 200);
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(Product $product): array
    {
        return [
            'id' => $product->id,
            'sku' => $product->sku,
            'name' => $product->name,
            'category' => $product->category->name,
            'price' => (float) $product->price,
            'stock_quantity' => $product->stock_quantity,
            'suppliers' => $product->suppliers
                ->map(fn (Supplier $supplier): array => [
                    'id' => $supplier->id,
                    'name' => $supplier->name,
                ])
                ->values(),
        ];
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => 'Комплектуючу із зазначеним ідентифікатором не знайдено.',
        ], 404);
    }
}
