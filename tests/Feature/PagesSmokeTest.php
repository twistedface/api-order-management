<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Country;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_page_renders_with_password_tools(): void
    {
        $response = $this->get('/register');

        $response->assertOk();
        $response->assertSee('Generate');
        $response->assertSee('Confirm Password');
    }

    public function test_dashboard_page_renders_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
    }

    public function test_categories_page_renders_for_authenticated_user(): void
    {
        $user = User::factory()->create();
        Category::create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'is_active' => true,
            'position' => 1,
        ]);

        $response = $this->actingAs($user)->get('/categories');

        $response->assertOk();
        $response->assertSee('Electronics');
    }

    public function test_category_can_be_created(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/categories', [
            'name' => 'Books',
            'slug' => 'books',
            'is_active' => '1',
        ]);

        $response->assertRedirect('/categories');
        $this->assertDatabaseHas('categories', ['slug' => 'books']);
    }

    public function test_products_page_renders_and_can_be_filtered(): void
    {
        $user = User::factory()->create();
        $country = Country::create(['name' => 'France', 'short_code' => 'FR']);
        $category = Category::create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'is_active' => true,
            'position' => 1,
        ]);

        $product = Product::create([
            'name' => 'Laptop',
            'description' => '<p>Nice laptop</p>',
            'price' => 999.99,
            'country_id' => $country->id,
        ]);
        $product->categories()->sync([$category->id]);

        $response = $this->actingAs($user)->get('/products?search=Laptop&category_id=' . $category->id);

        $response->assertOk();
        $response->assertSee('Laptop');
    }

    public function test_product_can_be_created(): void
    {
        $user = User::factory()->create();
        $country = Country::create(['name' => 'France', 'short_code' => 'FR']);
        $category = Category::create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'is_active' => true,
            'position' => 1,
        ]);

        $response = $this->actingAs($user)->post('/products', [
            'name' => 'Phone',
            'description' => '<p>A phone</p>',
            'price' => 499.50,
            'country_id' => $country->id,
            'category_ids' => [$category->id],
        ]);

        $response->assertRedirect('/products');
        $this->assertDatabaseHas('products', ['name' => 'Phone']);
        $this->assertDatabaseHas('category_product', ['category_id' => $category->id]);
    }

    public function test_products_can_be_exported(): void
    {
        $user = User::factory()->create();
        $country = Country::create(['name' => 'France', 'short_code' => 'FR']);
        Product::create([
            'name' => 'Laptop',
            'price' => 999.99,
            'country_id' => $country->id,
        ]);

        foreach (['csv', 'xlsx', 'pdf'] as $format) {
            $response = $this->actingAs($user)->get('/products/export?format=' . $format);

            $response->assertOk();
        }
    }

    public function test_orders_page_renders(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/orders');

        $response->assertOk();
    }

    public function test_order_create_and_edit_pages_render(): void
    {
        $user = User::factory()->create();
        $country = Country::create(['name' => 'France', 'short_code' => 'FR']);
        $product = Product::create([
            'name' => 'Product A',
            'price' => 10.00,
            'country_id' => $country->id,
        ]);

        $this->actingAs($user)->get('/orders/create')->assertOk();

        $order = Order::create([
            'user_id' => $user->id,
            'order_date' => '2025-01-04 10:00:00',
            'subtotal' => 10.00,
            'taxes' => 2.10,
            'total' => 12.10,
        ]);
        $order->products()->attach($product->id, ['quantity' => 1, 'price' => 10.00]);

        $this->actingAs($user)->get('/orders/' . $order->id . '/edit')->assertOk();
    }

    public function test_order_can_be_created_and_totals_are_calculated(): void
    {
        $admin = User::factory()->create();
        $customer = User::factory()->create(['name' => 'Jane Customer']);
        $country = Country::create(['name' => 'France', 'short_code' => 'FR']);

        $productA = Product::create([
            'name' => 'Product A',
            'price' => 10.00,
            'country_id' => $country->id,
        ]);

        $productB = Product::create([
            'name' => 'Product B',
            'price' => 5.00,
            'country_id' => $country->id,
        ]);

        $response = $this->actingAs($admin)->post('/orders', [
            'user_id' => $customer->id,
            'order_date' => '2025-01-04 10:00:00',
            'items' => [
                ['product_id' => $productA->id, 'quantity' => 2],
                ['product_id' => $productB->id, 'quantity' => 1],
            ],
        ]);

        $response->assertRedirect('/orders');

        $order = Order::first();

        $this->assertNotNull($order);
        $this->assertEquals(25.00, (float) $order->subtotal);
        $this->assertEquals(5.25, (float) $order->taxes);
        $this->assertEquals(30.25, (float) $order->total);
        $this->assertDatabaseHas('order_product', [
            'order_id' => $order->id,
            'product_id' => $productA->id,
            'quantity' => 2,
        ]);
    }
}
