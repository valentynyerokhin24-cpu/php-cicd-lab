<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductAccessTest extends TestCase
{
    use RefreshDatabase;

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
        $supplier = Supplier::factory()->create();

        $response = $this->withHeaders([
            'X-App-Client' => 'PC-Store-Admin-Panel',
        ])->postJson('/products', [
            'sku' => 'RAM-DDR5-32GB',
            'name' => 'Оперативна памʼять Kingston Fury 32GB DDR5',
            'category' => 'Оперативна памʼять',
            'price' => 4800,
            'stock_quantity' => 15,
            'supplier_ids' => [$supplier->id],
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'created',
                'data' => [
                    'sku' => 'RAM-DDR5-32GB',
                    'price' => 4800,
                    'category' => 'Оперативна памʼять',
                    'suppliers' => [
                        ['id' => $supplier->id, 'name' => $supplier->name],
                    ],
                ],
            ]);

        $response->assertHeader('X-Security-Policy', 'Enforced');
        $this->assertDatabaseHas('products', [
            'sku' => 'RAM-DDR5-32GB',
            'category_id' => Category::where('name', 'Оперативна памʼять')->value('id'),
        ]);
        $this->assertDatabaseHas('product_supplier', [
            'supplier_id' => $supplier->id,
        ]);
    }

    public function test_update_syncs_suppliers_and_delete_removes_the_product(): void
    {
        $product = Product::factory()->create();
        $supplier = Supplier::factory()->create();
        $otherSupplier = Supplier::factory()->create();
        $product->suppliers()->attach($supplier);

        $this->withHeaders([
            'X-App-Client' => 'PC-Store-Admin-Panel',
        ])->patchJson('/products/'.$product->id, [
            'name' => 'Оновлений товар',
            'supplier_ids' => [$otherSupplier->id],
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Оновлений товар')
            ->assertJsonPath('data.suppliers.0.id', $otherSupplier->id);

        $this->assertDatabaseMissing('product_supplier', [
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
        ]);
        $this->assertDatabaseHas('product_supplier', [
            'product_id' => $product->id,
            'supplier_id' => $otherSupplier->id,
        ]);

        $this->withHeaders([
            'X-App-Client' => 'PC-Store-Admin-Panel',
        ])->deleteJson('/products/'.$product->id)->assertOk();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseMissing('product_supplier', ['product_id' => $product->id]);
    }

    public function test_database_seeder_creates_related_catalog_data(): void
    {
        $this->seed();

        $this->getJson('/products')
            ->assertOk()
            ->assertJsonPath('count', 3)
            ->assertJsonPath('data.0.category', 'Відеокарти')
            ->assertJsonPath('data.0.suppliers.0.name', 'NVIDIA');
    }

    public function test_inventory_changes_require_the_client_header(): void
    {
        $product = Product::factory()->create();

        $this->patchJson('/products/'.$product->id, ['name' => 'Оновлення'])
            ->assertForbidden()
            ->assertJson(['status' => 'access_denied']);
    }
}
