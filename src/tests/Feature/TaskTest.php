<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    // 一覧を表示できる
    public function test_user_can_view_tasks(): void
    {
        Task::factory()->count(3)->create();

        $user = User::factory()->create();
        
        $response = $this->actingAs($user)->get('/tasks');

        $response->assertStatus(200);
        $response->assertViewIs('tasks.index');
        $response->assertViewHas('tasks');
    }

    // 詳細を表示できる
    public function test_user_can_view_task_detail(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->get("/tasks/{$task->id}");

        $response->assertStatus(200);
        $response->assertSee($task->title); // 画面にタイトルが出ているか
    }

    // ログイン中なら作成できる
    public function test_authenticated_user_can_create_task(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/tasks', [
            'title' => 'テストタスク',
            'description' => 'タスクの説明です',
        ]);

        $response->assertRedirect(route('tasks.index'));
        $this->assertDatabaseHas('tasks', [
            'title' => 'テストタスク',
            'user_id' => $user->id,
        ]);
    }

    // 自分のタスクを更新できる
    public function test_owner_can_update_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->put("/tasks/{$task->id}", [
            'title' => '新しいタイトル',
            'description' => '新しい説明',
        ]);

        $response->assertRedirect(route('tasks.show', $task));
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => '新しいタイトル',
        ]);
    }

    // 自分のタスクを削除できる
    public function test_owner_can_delete_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->delete("/tasks/{$task->id}");

        $response->assertRedirect(route('tasks.index'));
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    // 未完了のタスクを完了に切り替えられる
    public function test_user_can_toggle_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->patch("/tasks/{$task->id}/toggle");

        $response->assertRedirect(route('tasks.index'));
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'is_completed' => true,
        ]);
    }

    // 未ログインでは作成できない
    public function test_guest_cannot_create_task(): void
    {
        $response = $this->post('/tasks', [
            'title' => 'テストタスク',
            'description' => 'タスクの説明です',
        ]);

        $response->assertRedirect('/login');
        $this->assertDatabaseMissing('tasks', ['title' => 'テストタスク']);
    }

    // 他の人のタスクは更新できない
    public function test_user_cannot_update_others_task(): void
    {
        $otherUser = User::factory()->create();
        $task = Task::factory()->create(['title' => '元のタイトル']);

        $response = $this->actingAs($otherUser)->put("/tasks/{$task->id}", [
            'title' => '書き換え',
            'description' => '新しい説明',
        ]);

        $response->assertStatus(403); // Forbidden
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => '元のタイトル',
        ]);
    }

    // 他の人のタスクは削除できない
    public function test_user_cannot_delete_others_task(): void
    {
        $otherUser = User::factory()->create();
        $task = Task::factory()->create(['title' => '元のタイトル']);

        $response = $this->actingAs($otherUser)->delete("/tasks/{$task->id}");

        $response->assertStatus(403); // Forbidden
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
        ]);
    }

        // タイトルが空ならエラー
    public function test_title_is_required(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/tasks', [
            'title' => '',
            'description' => 'タスクの説明です',
        ]);

        $response->assertSessionHasErrors(['title']);
    }

    // 255文字なら保存できる
    public function test_title_can_be_255_characters(): void
    {
        $user = User::factory()->create();
        $title = str_repeat('あ', 255);

        $response = $this->actingAs($user)->post('/tasks', [
            'title' => $title,
            'description' => 'タスクの説明です',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tasks', ['title' => $title]);
    }

    // 256文字ならエラー
    public function test_title_cannot_be_256_characters(): void
    {
        $user = User::factory()->create();
        $title = str_repeat('あ', 256);

        $response = $this->actingAs($user)->post('/tasks', [
            'title' => $title,
            'description' => 'タスクの説明です',
        ]);

        $response->assertSessionHasErrors(['title']);
    }
}
