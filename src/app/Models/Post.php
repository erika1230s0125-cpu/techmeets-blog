<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    use HasFactory;
    protected $fillable = [
        'title',
        'content',
        'category',
        'user_id',
        'image_path',
    ];

    // この投稿に付いたコメント（投稿はたくさんのコメントを持つ）
    /**
    * @return HasMany<Comment, $this>
    */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    // この投稿を作ったユーザー（投稿は1人のユーザーに属する）
    /**
    * @return BelongsTo<User, $this>
    */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // この投稿に付いたいいね（投稿はたくさんのいいねを持つ）
    /**
    * @return HasMany<Like, $this>
    */
    public function likes(): HasMany
    {
        return $this->hasMany(Like::class);
    }
}
