<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

class ProductApiController extends Controller
{
    #[OA\Get(
        path: '/products',
        summary: 'Отримати список товарів із пагінацією',
        tags: ['Products'],
        responses: [new OA\Response(response: 200, description: 'Список товарів')]
    )]
    public function index(): AnonymousResourceCollection
    {
        $products = Product::query()
            ->with(['category:id,name', 'suppliers:id,name'])
            ->orderByDesc('id')
            ->paginate(10);

        return ProductResource::collection($products);
    }

    #[OA\Get(
        path: '/products/{product}',
        summary: 'Отримати товар за ідентифікатором',
        tags: ['Products'],
        parameters: [new OA\Parameter(
            name: 'product',
            in: 'path',
            required: true,
            schema: new OA\Schema(type: 'integer')
        )],
        responses: [
            new OA\Response(response: 200, description: 'Інформація про товар'),
            new OA\Response(response: 404, description: 'Товар не знайдено'),
        ]
    )]
    public function show(Product $product): ProductResource
    {
        return new ProductResource($product->load(['category:id,name', 'suppliers:id,name']));
    }

    #[OA\Post(
        path: '/products',
        summary: 'Створити товар від імені автентифікованого користувача',
        security: [['bearerAuth' => []]],
        tags: ['Products'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['sku', 'name', 'category_id', 'price', 'stock_quantity'],
                properties: [
                    new OA\Property(property: 'sku', type: 'string', example: 'GPU-RTX5070'),
                    new OA\Property(property: 'name', type: 'string', example: 'GeForce RTX 5070'),
                    new OA\Property(property: 'category_id', type: 'integer', example: 1),
                    new OA\Property(property: 'price', type: 'number', format: 'float', example: 45999.99),
                    new OA\Property(property: 'stock_quantity', type: 'integer', example: 5),
                    new OA\Property(property: 'supplier_ids', type: 'array', items: new OA\Items(type: 'integer'), example: [1]),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Товар створено'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Product::class);

        $validated = $request->validate([
            'sku' => ['required', 'string', 'min:3', 'max:50', 'unique:products,sku'],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'supplier_ids' => ['sometimes', 'array'],
            'supplier_ids.*' => ['integer', 'distinct', 'exists:suppliers,id'],
        ]);

        $supplierIds = $validated['supplier_ids'] ?? [];
        unset($validated['supplier_ids']);

        $product = DB::transaction(function () use ($validated, $supplierIds, $request): Product {
            $product = Product::create([
                ...$validated,
                'user_id' => $request->user()->id,
            ]);
            $product->suppliers()->sync($supplierIds);

            return $product;
        });

        $product->load(['category:id,name', 'suppliers:id,name']);

        return (new ProductResource($product))->response()->setStatusCode(201);
    }

    #[OA\Put(
        path: '/products/{product}',
        summary: 'Оновити власний товар',
        security: [['bearerAuth' => []]],
        tags: ['Products'],
        parameters: [new OA\Parameter(
            name: 'product',
            in: 'path',
            required: true,
            schema: new OA\Schema(type: 'integer')
        )],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'sku', type: 'string', example: 'GPU-RTX5070'),
                    new OA\Property(property: 'name', type: 'string', example: 'GeForce RTX 5070 Ti'),
                    new OA\Property(property: 'category_id', type: 'integer', example: 1),
                    new OA\Property(property: 'price', type: 'number', format: 'float', example: 47999.99),
                    new OA\Property(property: 'stock_quantity', type: 'integer', example: 3),
                    new OA\Property(property: 'supplier_ids', type: 'array', items: new OA\Items(type: 'integer'), example: [1]),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Товар оновлено'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Заборонено: товар належить іншому користувачу'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function update(Request $request, Product $product): ProductResource
    {
        $this->authorize('update', $product);

        $validated = $request->validate([
            'sku' => ['sometimes', 'required', 'string', 'min:3', 'max:50', Rule::unique('products', 'sku')->ignore($product->id)],
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:255'],
            'category_id' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'stock_quantity' => ['sometimes', 'required', 'integer', 'min:0'],
            'supplier_ids' => ['sometimes', 'array'],
            'supplier_ids.*' => ['integer', 'distinct', 'exists:suppliers,id'],
        ]);

        $supplierIds = $validated['supplier_ids'] ?? null;
        unset($validated['supplier_ids']);

        DB::transaction(function () use ($product, $validated, $supplierIds): void {
            $product->update($validated);

            if ($supplierIds !== null) {
                $product->suppliers()->sync($supplierIds);
            }
        });

        return new ProductResource($product->load(['category:id,name', 'suppliers:id,name']));
    }

    #[OA\Delete(
        path: '/products/{product}',
        summary: 'Видалити власний товар',
        security: [['bearerAuth' => []]],
        tags: ['Products'],
        parameters: [new OA\Parameter(
            name: 'product',
            in: 'path',
            required: true,
            schema: new OA\Schema(type: 'integer')
        )],
        responses: [
            new OA\Response(response: 200, description: 'Товар видалено'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Заборонено: товар належить іншому користувачу'),
        ]
    )]
    public function destroy(Product $product): JsonResponse
    {
        $this->authorize('delete', $product);
        $product->delete();

        return response()->json(['message' => 'Товар видалено.']);
    }
}
