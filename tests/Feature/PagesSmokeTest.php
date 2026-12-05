<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Country;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesSmokeTest extends TestCase
{
    use RefreshDatabase;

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
}
