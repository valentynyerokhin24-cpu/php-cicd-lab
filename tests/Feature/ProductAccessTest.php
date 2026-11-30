<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class ProductAccessTest extends TestCase
{
    public function test_health_and_products_list_endpoints_return_ok(): void
    {
        $this->getJson('/health')
            ->assertStatus(200)
            ->assertJson(['status' => 'OK']);

        $this->getJson('/products')
            ->assertStatus(200)
            ->assertJson(['status' => 'success']);
    }

    public function test_show_non_existent_product_returns_404(): void
    {
        $this->getJson('/products/999')
            ->assertStatus(404)
            ->assertJson(['status' => 'error']);
    }

    public function test_request_without_client_header_is_blocked_by_middleware(): void
    {
        $response = $this->postJson('/products', [
            'sku' => 'RAM-DDR5-32GB',
            'name' => 'Оперативна памʼять Kingston Fury 32GB DDR5',
            'category' => 'Оперативна памʼять',
            'price' => 4800,
            'stock_quantity' => 15,
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'status' => 'access_denied',
            ]);
    }

    public function test_request_with_valid_header_passes_middleware_and_creates_product(): void
    {
        $response = $this->withHeaders([
            'X-App-Client' => 'PC-Store-Admin-Panel',
        ])->postJson('/products', [
            'sku' => 'RAM-DDR5-32GB',
            'name' => 'Оперативна памʼять Kingston Fury 32GB DDR5',
            'category' => 'Оперативна памʼять',
            'price' => 4800,
            'stock_quantity' => 15,
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'created',
                'data' => [
                    'sku' => 'RAM-DDR5-32GB',
                    'price' => 4800,
                ],
            ]);

        $response->assertHeader('X-Security-Policy', 'Enforced');
    }
}
