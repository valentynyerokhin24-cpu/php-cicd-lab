<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\SendProductCreatedNotificationJob;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProductService
{
    public function getPaginatedList(int $perPage = 10): LengthAwarePaginator
    {
        return Product::query()
            ->with(['category:id,name', 'suppliers:id,name', 'user:id,name'])
            ->latest()
            ->paginate($perPage);
    }

    public function getAllWithRelations(): Collection
    {
        return Product::query()
            ->with(['category:id,name', 'suppliers:id,name', 'user:id,name'])
            ->get();
    }

    public function createProduct(array $data, ?User $author = null): Product
    {
        $product = DB::transaction(function () use ($data, $author): Product {
            $categoryId = $this->resolveCategoryId($data);

            $payload = [
                'category_id' => $categoryId,
                'sku' => $data['sku'],
                'name' => $data['name'],
                'price' => $data['price'],
                'stock_quantity' => $data['stock_quantity'] ?? 0,
            ];

            if (array_key_exists('description', $data)) {
                $payload['description'] = $data['description'];
            }

            if ($author !== null) {
                $payload['user_id'] = $author->id;
            }

            $product = Product::create($payload);

            if (array_key_exists('supplier_ids', $data)) {
                $product->suppliers()->sync($data['supplier_ids'] ?? []);
            } elseif (array_key_exists('suppliers', $data)) {
                $product->suppliers()->sync($data['suppliers'] ?? []);
            } elseif (array_key_exists('tags', $data) && method_exists($product, 'tags')) {
                $product->tags()->sync($data['tags'] ?? []);
            }

            return $product;
        });

        $product->load(['category:id,name', 'suppliers:id,name', 'user:id,name']);

        SendProductCreatedNotificationJob::dispatch($product);

        return $product;
    }

    public function updateProduct(Product $product, array $data): Product
    {
        $updated = DB::transaction(function () use ($product, $data): Product {
            $payload = [];

            if (array_key_exists('sku', $data)) {
                $payload['sku'] = $data['sku'];
            }
            if (array_key_exists('name', $data)) {
                $payload['name'] = $data['name'];
            }
            if (array_key_exists('description', $data)) {
                $payload['description'] = $data['description'];
            }
            if (array_key_exists('price', $data)) {
                $payload['price'] = $data['price'];
            }
            if (array_key_exists('stock_quantity', $data)) {
                $payload['stock_quantity'] = $data['stock_quantity'];
            }
            if (! empty($data['category_id'])) {
                $payload['category_id'] = (int) $data['category_id'];
            } elseif (! empty($data['category'])) {
                $category = Category::firstOrCreate(['name' => (string) $data['category']]);
                $payload['category_id'] = (int) $category->id;
            }

            if ($payload !== []) {
                $product->update($payload);
            }

            if (array_key_exists('supplier_ids', $data)) {
                $product->suppliers()->sync($data['supplier_ids'] ?? []);
            } elseif (array_key_exists('suppliers', $data)) {
                $product->suppliers()->sync($data['suppliers'] ?? []);
            } elseif (array_key_exists('tags', $data) && method_exists($product, 'tags')) {
                $product->tags()->sync($data['tags'] ?? []);
            }

            return $product;
        });

        return $updated->load(['category:id,name', 'suppliers:id,name', 'user:id,name']);
    }

    public function deleteProduct(Product $product): void
    {
        DB::transaction(function () use ($product): void {
            if (method_exists($product, 'suppliers')) {
                $product->suppliers()->detach();
            } elseif (method_exists($product, 'tags')) {
                $product->tags()->detach();
            }

            $product->delete();
        });
    }

    public function calculateDiscountedPrice(float $price, float $discountPercent): float
    {
        if ($discountPercent < 0 || $discountPercent > 100) {
            throw new InvalidArgumentException('Відсоток знижки має бути в межах від 0 до 100.');
        }

        return round($price * (1 - $discountPercent / 100), 2);
    }

    private function resolveCategoryId(array $data): int
    {
        if (! empty($data['category_id'])) {
            return (int) $data['category_id'];
        }

        $category = Category::firstOrCreate(['name' => (string) ($data['category'] ?? 'General')]);

        return (int) $category->id;
    }
}
