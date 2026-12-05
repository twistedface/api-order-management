<?php

namespace Tests\Feature;

use App\Models\Category;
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
}
