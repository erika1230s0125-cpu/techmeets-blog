<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    // 一覧を表示できる
    public function test_user_can_view_products(): void
    {
        Product::factory()->count(3)->create();

        $response = $this->get('/products');

        $response->assertStatus(200);
        $response->assertViewIs('products.index');
        $response->assertViewHas('products');
    }

    // 詳細を表示できる
    public function test_user_can_view_product_detail(): void
    {
        $product = Product::factory()->create();

        $response = $this->get("/products/{$product->id}");

        $response->assertStatus(200);
        $response->assertSee($product->name); // 画面に名前が出ているか
    }

    // 商品を作成できる
    public function test_owner_can_create_product(): void
    {
        $response = $this->post('/products', [
            'name' => 'テスト商品',
            'price' => 1000,
            'description' => '商品の説明です',
            'stock' => 10,
            'category' => 'electronics',
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'name' => 'テスト商品',
            'price' => 1000,
            'description' => '商品の説明です',
            'stock' => 10,
            'category' => 'electronics',
        ]);
    }

    // 商品を更新できる
    public function test_owner_can_update_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $response = $this->actingAs($user)->put("/products/{$product->id}", [
            'name' => '新しい商品名',
            'price' => 1500,
            'description' => '新しい商品の説明',
            'stock' => 15,
            'category' => 'electronics',
        ]);

        $response->assertRedirect(route('products.show', $product));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => '新しい商品名',
        ]);
    }

    // 商品を削除できる
    public function test_owner_can_delete_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $response = $this->actingAs($user)->delete("/products/{$product->id}");

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    // 名前が空ならエラー
    public function test_name_is_required(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/products', [
            'name' => '',
            'price' => 1000,
            'description' => '商品の説明です',
            'stock' => 10,
            'category' => 'electronics',
        ]);

        $response->assertSessionHasErrors(['name']);
    }

    // 価格が0でもエラーにならない
    public function test_price_can_be_zero(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/products', [
            'name' => 'テスト商品',
            'price' => 0,
            'description' => '商品の説明です',
            'stock' => 10,
            'category' => 'electronics',
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'name' => 'テスト商品',
            'price' => 0,
            'description' => '商品の説明です',
            'stock' => 10,
            'category' => 'electronics',
        ]);
    }

    // 価格がマイナスならエラー
    public function test_price_cannot_be_negative(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/products', [
            'name' => 'テスト商品',
            'price' => -1,
            'description' => '商品の説明です',
            'stock' => 10,
            'category' => 'electronics',
        ]);

        $response->assertSessionHasErrors(['price']);
    }
}
