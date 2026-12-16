<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostTest extends TestCase
{
    use RefreshDatabase;

    // 一覧を表示できる
    public function test_user_can_view_posts(): void
    {
        Post::factory()->count(3)->create();

        $response = $this->get('/posts');

        $response->assertStatus(200);
        $response->assertViewIs('posts.index');
        $response->assertViewHas('posts');
    }

    // 詳細を表示できる
    public function test_user_can_view_post_detail(): void
    {
        $post = Post::factory()->create();

        $response = $this->get("/posts/{$post->id}");

        $response->assertStatus(200);
        $response->assertSee($post->title); // 画面にタイトルが出ているか
    }

    // ログイン中なら作成できる
    public function test_authenticated_user_can_create_post(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/posts', [
            'title' => 'テスト投稿',
            'category' => 'blog',
            'content' => '本文です',
        ]);

        $response->assertRedirect(route('posts.index'));
        $this->assertDatabaseHas('posts', [
            'title' => 'テスト投稿',
            'user_id' => $user->id,
        ]);
    }

    // 画像付きで投稿すると、WebPに変換して保存される
    public function test_uploaded_image_is_converted_to_webp(): void
    {
        Storage::fake('s3');   // 本物のS3の代わりに、テスト用の保存先を使う
        $user = User::factory()->create();

        $this->actingAs($user)->post('/posts', [
            'title' => '画像付き投稿',
            'category' => 'blog',
            'content' => '本文です',
            'image' => UploadedFile::fake()->image('photo.jpg', 100, 100),
        ])->assertRedirect(route('posts.index'));

        $post = Post::first();

        $this->assertStringEndsWith('.webp', $post->image_path);
        Storage::disk('s3')->assertExists($post->image_path);
    }

    // 自分の投稿を更新できる
    public function test_owner_can_update_post(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->put("/posts/{$post->id}", [
            'title' => '新しいタイトル',
            'category' => 'blog',
            'content' => '新しい本文',
        ]);

        $response->assertRedirect(route('posts.show', $post));
        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => '新しいタイトル',
        ]);
    }

    // 自分の投稿を削除できる
    public function test_owner_can_delete_post(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->delete("/posts/{$post->id}");

        $response->assertRedirect(route('posts.index'));
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    // 未ログインでは作成できない
    public function test_guest_cannot_create_post(): void
    {
        $response = $this->post('/posts', [
            'title' => 'テスト投稿',
            'category' => 'blog',
            'content' => '本文です',
        ]);

        $response->assertRedirect('/login');
        $this->assertDatabaseMissing('posts', ['title' => 'テスト投稿']);
    }

    // 他の人の投稿は更新できない
    public function test_user_cannot_update_others_post(): void
    {
        $otherUser = User::factory()->create();
        $post = Post::factory()->create(['title' => '元のタイトル']);

        $response = $this->actingAs($otherUser)->put("/posts/{$post->id}", [
            'title' => '書き換え',
            'category' => 'blog',
            'content' => '本文です',
        ]);

        $response->assertStatus(403); // Forbidden
        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => '元のタイトル',
        ]);
    }

    // 他の人の投稿は削除できない
    public function test_user_cannot_delete_others_post(): void
    {
        $otherUser = User::factory()->create();
        $post = Post::factory()->create();

        $response = $this->actingAs($otherUser)->delete("/posts/{$post->id}");

        $response->assertStatus(403); // Forbidden
        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
        ]);
    }

    // タイトルが空ならエラー
    public function test_title_is_required(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/posts', [
            'title' => '',
            'category' => 'blog',
            'content' => '本文です',
        ]);

        $response->assertSessionHasErrors(['title']);
    }

    // 200文字なら保存できる
    public function test_title_can_be_200_characters(): void
    {
        $user = User::factory()->create();
        $title = str_repeat('あ', 200);

        $response = $this->actingAs($user)->post('/posts', [
            'title' => $title,
            'category' => 'blog',
            'content' => '本文です',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('posts', ['title' => $title]);
    }

    // 201文字ならエラー
    public function test_title_cannot_be_201_characters(): void
    {
        $user = User::factory()->create();
        $title = str_repeat('あ', 201);

        $response = $this->actingAs($user)->post('/posts', [
            'title' => $title,
            'category' => 'blog',
            'content' => '本文です',
        ]);

        $response->assertSessionHasErrors(['title']);
    }
}
