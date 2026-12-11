<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comment extends Model
{
    protected $fillable = [
        'content',
        'user_id',
        'post_id',
    ];

    // コメントを書いたユーザー（コメントは1人のユーザーに属する）
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // コメントが付いている投稿（コメントは1つの投稿に属する）
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
