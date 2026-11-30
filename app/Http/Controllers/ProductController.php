<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * @var array<int, array<string, mixed>>
     */
    private array $items = [
        [
            'id' => 1,
            'sku' => 'GPU-RTX5070',
            'name' => 'Відеокарта NVIDIA GeForce RTX 5070 12GB',
            'category' => 'Відеокарти',
            'price' => 31999.0,
            'stock_quantity' => 5,
        ],
        [
            'id' => 2,
            'sku' => 'CPU-R7-7800X3D',
            'name' => 'Процесор AMD Ryzen 7 7800X3D',
            'category' => 'Процесори',
            'price' => 18500.0,
            'stock_quantity' => 12,
        ],
        [
            'id' => 3,
            'sku' => 'SSD-990PRO-1TB',
            'name' => 'SSD Samsung 990 PRO 1TB NVMe',
            'category' => 'Накопичувачі',
            'price' => 4650.0,
            'stock_quantity' => 20,
        ],
    ];

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'count' => count($this->items),
            'data' => $this->items,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sku' => ['required', 'string', 'min:3', 'max:50'],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'category' => ['required', 'string', 'min:2', 'max:100'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
        ]);

        $newItem = [
            'id' => count($this->items) + 1,
            'sku' => $validated['sku'],
            'name' => $validated['name'],
            'category' => $validated['category'],
            'price' => (float) $validated['price'],
            'stock_quantity' => (int) $validated['stock_quantity'],
        ];

        $this->items[] = $newItem;

        return response()->json([
            'status' => 'created',
            'data' => $newItem,
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $itemId = (int) $id;

        foreach ($this->items as $item) {
            if ($item['id'] === $itemId) {
                return response()->json([
                    'status' => 'success',
                    'data' => $item,
                ], 200);
            }
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Комплектуючу із зазначеним ідентифікатором не знайдено.',
        ], 404);
    }
}
