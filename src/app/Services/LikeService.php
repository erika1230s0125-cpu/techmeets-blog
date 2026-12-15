<?php

namespace App\Services;

use App\Models\Post;
use Illuminate\Support\Facades\Cache;

class LikeService
{
    // いいねしていれば取り消し、していなければ付ける
    public function toggle(Post $post, int $userId): void
    {
        // LikeController の toggle の中身（return の前まで）を移す
        // auth()->id() は $userId に置き換える
        $like = $post->likes()->where('user_id', $userId)->first();

        if ($like) {
            // すでにいいねしている → 消す
            $like->delete();
        } else {
            // まだしていない → 作る
            $post->likes()->create(['user_id' => $userId]);
        }
        Cache::tags(['posts'])->flush();
    }
}
