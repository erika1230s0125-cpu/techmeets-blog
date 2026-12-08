<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostApiTest extends TestCase
{
    use RefreshDatabase;

    // 一覧をJSONで取得できる
    public function test_can_get_posts(): void
    {
        Post::factory()->count(3)->create();

        $response = $this->getJson('/api/posts');

        $response->assertStatus(200);
        $response->assertJsonCount(3, 'data');
    }

    // 詳細をJSONで取得できる
    public function test_can_get_post_detail(): void
    {
        $post = Post::factory()->create();

        $response = $this->getJson("/api/posts/{$post->id}");

        $response->assertStatus(200);
        $response->assertJsonPath('data.title', $post->title);
    }

    // 存在しない投稿は404
    public function test_returns_404_for_missing_post(): void
    {
        $response = $this->getJson('/api/posts/999');

        $response->assertStatus(404);
    }

    // 投稿を作成できる
    public function test_can_create_post(): void
    {
        User::factory()->create(['email' => 'test@example.com']);

        $response = $this->postJson('/api/posts', [
            'title' => 'Test Post',
            'content' => 'This is a test post.',
            'category' => 'blog',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('posts', ['title' => 'Test Post']);
    }

    // タイトルが空なら422
    public function test_title_is_required(): void
    {
        $response = $this->postJson('/api/posts', [
            'title' => '',
            'content' => 'This is a test post.',
            'category' => 'blog',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['title']);
    }
}
