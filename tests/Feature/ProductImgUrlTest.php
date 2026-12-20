<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductImgUrlTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        return $admin;
    }

    public function test_admin_can_create_and_update_product_with_img_url(): void
    {
        $this->actingAsAdmin();
        $category = Category::create(['name' => 'Smartphones']);

        $createResponse = $this->postJson('/api/products', [
            'category_id' => $category->id,
            'name' => 'Pixel 9',
            'brand' => 'Google',
            'model' => 'G9',
            'sku' => 'PH-GOG-009',
            'price' => 699.00,
            'img_url' => 'https://example.com/pixel9.jpg',
            'description' => 'Google Pixel 9',
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.img_url', 'https://example.com/pixel9.jpg');

        $productId = $createResponse->json('data.id');

        $updateResponse = $this->putJson("/api/products/{$productId}", [
            'img_url' => 'https://example.com/pixel9-v2.jpg',
        ]);

        $updateResponse
            ->assertOk()
            ->assertJsonPath('data.img_url', 'https://example.com/pixel9-v2.jpg');

        $this->assertDatabaseHas('products', [
            'id' => $productId,
            'img_url' => 'https://example.com/pixel9-v2.jpg',
        ]);
    }

    public function test_create_product_accepts_img_url_camel_case_alias_and_nullable(): void
    {
        $this->actingAsAdmin();
        $category = Category::create(['name' => 'Accessories']);

        $aliasResponse = $this->postJson('/api/products', [
            'category_id' => $category->id,
            'name' => 'USB-C Cable',
            'brand' => 'Anker',
            'model' => 'A8012',
            'sku' => 'ACC-ANK-001',
            'price' => 19.99,
            'imgUrl' => 'https://example.com/cable.png',
        ]);

        $aliasResponse
            ->assertCreated()
            ->assertJsonPath('data.img_url', 'https://example.com/cable.png');

        $nullResponse = $this->postJson('/api/products', [
            'category_id' => $category->id,
            'name' => 'Screen Protector',
            'brand' => 'Spigen',
            'model' => 'SP-01',
            'sku' => 'ACC-SPG-001',
            'price' => 14.99,
        ]);

        $nullResponse
            ->assertCreated()
            ->assertJsonPath('data.img_url', null);
    }

    public function test_create_product_rejects_invalid_img_url(): void
    {
        $this->actingAsAdmin();
        $category = Category::create(['name' => 'Tablets']);

        $response = $this->postJson('/api/products', [
            'category_id' => $category->id,
            'name' => 'iPad Air',
            'brand' => 'Apple',
            'model' => 'M2',
            'sku' => 'TAB-APL-001',
            'price' => 599.00,
            'img_url' => 'not-a-valid-url',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['img_url']);

        $this->assertSame(0, Product::count());
    }
}
