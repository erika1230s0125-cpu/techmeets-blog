<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LikeTest extends TestCase
{
    use RefreshDatabase;

    // いいねできる
    public function test_user_can_like_post(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        $response = $this->actingAs($user)->post("/posts/{$post->id}/like");

        $response->assertRedirect(route('posts.show', $post));
        $this->assertDatabaseHas('likes', [
            'user_id' => $user->id,
            'post_id' => $post->id,
        ]);
    }

    // もう一度押すと取り消せる
    public function test_user_can_unlike_post(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        $this->actingAs($user)->post("/posts/{$post->id}/like");
        $this->actingAs($user)->post("/posts/{$post->id}/like");

        $this->assertDatabaseMissing('likes', [
            'user_id' => $user->id,
            'post_id' => $post->id,
        ]);
    }

    // 未ログインではいいねできない
    public function test_guest_cannot_like_post(): void
    {
        $post = Post::factory()->create();

        $response = $this->post("/posts/{$post->id}/like");
        $response->assertRedirect(route('login'));
    }

    // 詳細画面にいいねの数が出る
    public function test_like_count_is_displayed(): void
    {
        $users = User::factory()->count(2)->create();
        $post = Post::factory()->create();

        foreach ($users as $user) {
            $this->actingAs($user)->post("/posts/{$post->id}/like");
        }

        $response = $this->get("/posts/{$post->id}");

        $response->assertSee('2 likes');
    }
}
