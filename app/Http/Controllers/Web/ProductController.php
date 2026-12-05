<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService
    ) {}

    public function index(): JsonResponse
    {
        $items = $this->productService
            ->getAllWithRelations()
            ->map(fn (Product $product): array => $this->toArray($product));

        return response()->json([
            'status' => 'success',
            'count' => $items->count(),
            'data' => $items,
        ], 200);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->productService->createProduct($request->validated(), $request->user());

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

    public function update(UpdateProductRequest $request, string $id): JsonResponse
    {
        $product = Product::query()->find((int) $id);

        if ($product === null) {
            return $this->notFound();
        }

        $updated = $this->productService->updateProduct($product, $request->validated());

        return response()->json([
            'status' => 'updated',
            'data' => $this->toArray($updated),
        ], 200);
    }

    public function destroy(string $id): JsonResponse
    {
        $product = Product::query()->find((int) $id);

        if ($product === null) {
            return $this->notFound();
        }

        $this->productService->deleteProduct($product);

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
            'category' => $product->category?->name,
            'price' => (float) $product->price,
            'stock_quantity' => (int) $product->stock_quantity,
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
            'message' => 'Товар із зазначеним ідентифікатором не знайдено.',
        ], 404);
    }
}
