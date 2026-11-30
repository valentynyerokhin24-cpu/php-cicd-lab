<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\AbstractEntity;
use App\Models\Product;
use App\Models\User;
use InvalidArgumentException;

class EntityFactory
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function createEntity(string $type, array $data): AbstractEntity
    {
        return match ($type) {
            'product' => new Product(
                id: (string) ($data['id'] ?? 'P-001'),
                createdAt: (string) ($data['createdAt'] ?? date('Y-m-d')),
                name: (string) ($data['name'] ?? 'Невідомий товар'),
                price: (float) ($data['price'] ?? 0.0),
            ),
            'user' => new User(
                id: (string) ($data['id'] ?? 'U-001'),
                createdAt: (string) ($data['createdAt'] ?? date('Y-m-d')),
                fullName: (string) ($data['fullName'] ?? 'Користувач'),
                email: (string) ($data['email'] ?? 'user@example.com'),
            ),
            default => throw new InvalidArgumentException("Невідомий тип сутності: {$type}"),
        };
    }
}
