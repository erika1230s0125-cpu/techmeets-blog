<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\LikeService;

class LikeController extends Controller
{
    public function __construct(
        private LikeService $likeService
    ) {}

    public function toggle(Post $post)
    {
        $this->likeService->toggle($post, auth()->id());
        
        return redirect()->route('posts.show', $post);
    }
}
