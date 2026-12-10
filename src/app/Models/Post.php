<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    // この投稿を作ったユーザー（投稿は1人のユーザーに属する）
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // この投稿に付いたいいね（投稿はたくさんのいいねを持つ）
    public function likes()
    {
        return $this->hasMany(Like::class);
    }
}
