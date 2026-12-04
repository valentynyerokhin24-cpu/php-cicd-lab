<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductApiSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_create_product(): void
    {
        $this->postJson('/api/v1/products', [])
            ->assertUnauthorized();
    }

    public function test_user_cannot_update_or_delete_another_users_product(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $product = Product::factory()->create(['user_id' => $owner->id]);

        Sanctum::actingAs($intruder);

        $this->putJson('/api/v1/products/'.$product->id, ['name' => 'Змінена назва'])
            ->assertForbidden();
        $this->deleteJson('/api/v1/products/'.$product->id)
            ->assertForbidden();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => $product->name,
        ]);
    }

    public function test_authenticated_user_can_create_product_and_becomes_its_owner(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/products', [
            'sku' => 'GPU-API-5070',
            'name' => 'GeForce RTX 5070',
            'category_id' => $category->id,
            'price' => 45999.99,
            'stock_quantity' => 4,
        ])
            ->assertCreated()
            ->assertJsonPath('data.owner_id', $user->id)
            ->assertJsonPath('data.category.id', $category->id);

        $this->assertDatabaseHas('products', [
            'sku' => 'GPU-API-5070',
            'user_id' => $user->id,
        ]);
    }

    public function test_product_list_and_details_are_public_and_use_resource_shape(): void
    {
        $product = Product::factory()->create();

        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonPath('data.0.id', $product->id)
            ->assertJsonPath('data.0.category.id', $product->category_id)
            ->assertJsonPath('data.0.owner_id', $product->user_id);

        $this->getJson('/api/v1/products/'.$product->id)
            ->assertOk()
            ->assertJsonPath('data.id', $product->id);
    }

    public function test_swagger_ui_and_openapi_document_are_available(): void
    {
        $this->get('/api/documentation')
            ->assertOk()
            ->assertSee('swagger-ui');

        $this->get('/docs')
            ->assertOk()
            ->assertJsonPath('openapi', '3.0.0');
    }

    public function test_api_register_login_and_logout_issue_and_revoke_token(): void
    {
        $registration = $this->postJson('/api/v1/register', [
            'name' => 'API User',
            'email' => 'api-user@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertCreated()
            ->assertJsonPath('user.email', 'api-user@example.com')
            ->assertJsonMissingPath('user.password');

        $token = $registration->json('token');
        $this->assertIsString($token);

        $login = $this->postJson('/api/v1/login', [
            'email' => 'api-user@example.com',
            'password' => 'password123',
        ])->assertOk();

        $this->assertIsString($login->json('token'));

        $this->withToken($token)
            ->postJson('/api/v1/logout')
            ->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'token' => hash('sha256', $token),
        ]);
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->postJson('/api/v1/logout')
            ->assertUnauthorized();
    }
}
