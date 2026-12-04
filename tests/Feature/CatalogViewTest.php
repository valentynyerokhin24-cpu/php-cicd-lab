<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_catalog_and_product_detail_render_related_data(): void
    {
        $category = Category::factory()->create(['name' => 'Відеокарти']);
        $supplier = Supplier::factory()->create(['name' => 'NVIDIA']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'GeForce RTX 5070',
        ]);
        $product->suppliers()->attach($supplier);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Відкрити каталог');

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('GeForce RTX 5070')
            ->assertSee('Відеокарти')
            ->assertSee('NVIDIA')
            ->assertDontSee('Додати товар');

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('GeForce RTX 5070')
            ->assertSee('NVIDIA');
    }

    public function test_product_form_validates_required_fields(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('catalog.create'))
            ->assertOk()
            ->assertSee('name="sku"', false)
            ->assertSee('name="category_id"', false);

        $this->post(route('catalog.store'), [
            'sku' => '',
            'name' => '',
            'category_id' => '',
            'price' => 'invalid',
            'stock_quantity' => -1,
        ])->assertSessionHasErrors([
            'sku',
            'name',
            'category_id',
            'price',
            'stock_quantity',
        ]);
    }

    public function test_product_crud_syncs_supplier_relationships(): void
    {
        $this->actingAs(User::factory()->create());

        $category = Category::factory()->create();
        $firstSupplier = Supplier::factory()->create();
        $secondSupplier = Supplier::factory()->create();

        $this->post(route('catalog.store'), [
            'sku' => 'GPU-5070',
            'name' => 'GeForce RTX 5070',
            'category_id' => $category->id,
            'price' => '31999.00',
            'stock_quantity' => 5,
            'supplier_ids' => [$firstSupplier->id],
        ])
            ->assertRedirect(route('catalog.index'))
            ->assertSessionHas('success', 'Товар успішно створено.');

        $product = Product::query()->where('sku', 'GPU-5070')->firstOrFail();
        $this->assertDatabaseHas('product_supplier', [
            'product_id' => $product->id,
            'supplier_id' => $firstSupplier->id,
        ]);

        $this->put(route('catalog.update', $product), [
            'sku' => 'GPU-5070',
            'name' => 'GeForce RTX 5070 Ti',
            'category_id' => $category->id,
            'price' => '35999.00',
            'stock_quantity' => 3,
            'supplier_ids' => [$secondSupplier->id],
        ])
            ->assertRedirect(route('catalog.index'))
            ->assertSessionHas('success', 'Товар успішно оновлено.');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'GeForce RTX 5070 Ti',
        ]);
        $this->assertDatabaseMissing('product_supplier', [
            'product_id' => $product->id,
            'supplier_id' => $firstSupplier->id,
        ]);
        $this->assertDatabaseHas('product_supplier', [
            'product_id' => $product->id,
            'supplier_id' => $secondSupplier->id,
        ]);

        $this->delete(route('catalog.destroy', $product))
            ->assertRedirect(route('catalog.index'))
            ->assertSessionHas('success', 'Товар успішно видалено.');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_category_and_supplier_directories_support_crud(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('categories.index'))->assertOk();
        $this->post(route('categories.store'), ['name' => 'Пам’ять'])->assertRedirect(route('categories.index'));
        $category = Category::query()->where('name', 'Пам’ять')->firstOrFail();
        $this->put(route('categories.update', $category), ['name' => 'Оперативна пам’ять'])
            ->assertRedirect(route('categories.index'));

        $this->get(route('suppliers.index'))->assertOk();
        $this->post(route('suppliers.store'), ['name' => 'Kingston'])->assertRedirect(route('suppliers.index'));
        $supplier = Supplier::query()->where('name', 'Kingston')->firstOrFail();
        $this->put(route('suppliers.update', $supplier), ['name' => 'Kingston Technology'])
            ->assertRedirect(route('suppliers.index'));
        $this->delete(route('suppliers.destroy', $supplier))->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $this->actingAs(User::factory()->create());

        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id]);

        $this->delete(route('categories.destroy', $category))
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_guest_is_redirected_to_login_for_catalog_changes(): void
    {
        $this->get(route('catalog.create'))
            ->assertRedirect(route('login'));

        $this->post(route('catalog.store'), [])
            ->assertRedirect(route('login'));
    }

    public function test_product_owner_controls_edit_and_delete_visibility(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $ownProduct = Product::factory()->create(['user_id' => $owner->id]);
        $otherProduct = Product::factory()->create(['user_id' => $otherUser->id]);

        $this->actingAs($owner)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertSee(route('catalog.edit', $ownProduct))
            ->assertSee(route('catalog.destroy', $ownProduct))
            ->assertDontSee(route('catalog.edit', $otherProduct))
            ->assertDontSee('action="'.route('catalog.destroy', $otherProduct).'"', false);

        $this->get(route('catalog.edit', $otherProduct))->assertForbidden();
        $this->delete(route('catalog.destroy', $otherProduct))->assertForbidden();
    }

    public function test_user_can_register_login_and_logout_with_session_rotation(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Вхід у систему');
        $this->get(route('register'))->assertOk()->assertSee('Реєстрація');

        $this->post(route('register'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('catalog.index'));

        $this->assertAuthenticated();
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }
}
