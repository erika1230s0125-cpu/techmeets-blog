<?php

namespace Tests\Unit;

use App\Models\Post;
use App\Models\User;
use App\Services\PostService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostServiceTest extends TestCase
{
    use RefreshDatabase;

    private PostService $postService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->postService = app(PostService::class);
    }

    // 正常系：投稿を作成できる
    public function test_create_post(): void
    {
        $user = User::factory()->create();

        $this->postService->createPost([
            'title' => 'テスト投稿',
            'category' => 'blog',
            'content' => '本文です',
            'user_id' => $user->id,
        ]);

        $this->assertDatabaseHas('posts', [
            'title' => 'テスト投稿',
            'user_id' => $user->id,
        ]);
    }

    // 正常系：投稿を更新できる
    public function test_update_post(): void
    {
        $post = Post::factory()->create(['title' => '古いタイトル']);

        $this->postService->updatePost($post, ['title' => '新しいタイトル']);

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => '新しいタイトル',
        ]);
    }

    // 正常系：投稿を削除できる
    public function test_delete_post(): void
    {
        $post = Post::factory()->create();

        $this->postService->deletePost($post);

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    // 異常系：タイトルがないとDBエラーになる
    public function test_create_post_throws_exception_without_title(): void
    {
        $user = User::factory()->create();

        $this->expectException(QueryException::class);

        $this->postService->createPost([
            // title をわざと書かない
            'category' => 'blog',
            'content' => '本文です',
            'user_id' => $user->id,
        ]);
    }
}
