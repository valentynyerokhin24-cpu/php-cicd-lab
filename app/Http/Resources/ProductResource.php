<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'price' => (float) $this->price,
            'stock_quantity' => $this->stock_quantity,
            'owner_id' => $this->user_id,
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ]),
            'suppliers' => $this->whenLoaded('suppliers', fn () => $this->suppliers
                ->map(fn ($supplier): array => [
                    'id' => $supplier->id,
                    'name' => $supplier->name,
                ])
                ->values()),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
