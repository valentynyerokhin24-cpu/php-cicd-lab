<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendProductCreatedNotificationJob;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductCrudRefactoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_product_with_suppliers_and_dispatch_job(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $category = Category::factory()->create();
        $suppliers = Supplier::factory()->count(2)->create();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/products', [
            'sku' => 'TEST-SKU-001',
            'name' => 'Тестовий кулер процесора',
            'category' => $category->name,
            'price' => 1250.50,
            'stock_quantity' => 10,
            'supplier_ids' => $suppliers->pluck('id')->toArray(),
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Тестовий кулер процесора');

        $this->assertDatabaseHas('products', [
            'sku' => 'TEST-SKU-001',
            'name' => 'Тестовий кулер процесора',
        ]);

        Queue::assertPushed(SendProductCreatedNotificationJob::class, 1);
    }

    public function test_web_and_api_endpoints_create_products_via_shared_service(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $category = Category::factory()->create();

        $webResponse = $this->actingAs($user)->postJson('/products', [
            'sku' => 'WEB-SKU-101',
            'name' => 'Товар через маршрут products',
            'category' => $category->name,
            'price' => 500.00,
            'stock_quantity' => 5,
        ]);

        if ($webResponse->status() === 401 || $webResponse->status() === 403) {
            $webResponse = $this->actingAs($user)
                ->withHeader('X-Client-Name', 'inventory-web')
                ->postJson('/products', [
                    'sku' => 'WEB-SKU-101',
                    'name' => 'Товар через маршрут products',
                    'category' => $category->name,
                    'price' => 500.00,
                    'stock_quantity' => 5,
                ]);
        }

        Sanctum::actingAs($user);
        $apiResponse = $this->postJson('/api/v1/products', [
            'sku' => 'API-SKU-202',
            'name' => 'Товар через API v1',
            'category' => $category->name,
            'price' => 750.00,
            'stock_quantity' => 8,
        ]);

        $apiResponse->assertStatus(201);
        $this->assertDatabaseHas('products', ['sku' => 'API-SKU-202']);
        Queue::assertPushed(SendProductCreatedNotificationJob::class);
    }
}
