<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\User;
use App\Repositories\PostRepository;
use App\Services\PostService;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function __construct(
        private PostService $postService,
        private PostRepository $postRepository
    ) {
    }

    public function index()
    {
        $posts = $this->postRepository->getAll();
        return PostResource::collection($posts);
    }

    public function show(int $id)
    {
        $post = $this->postRepository->findById($id);
        return new PostResource($post);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'   => 'required|max:200',
            'category' => 'required|max:50',
            'content' => 'required',
        ]);

        // 今週の API は認証なし。Seeder で作ったテスト用ユーザーの投稿として保存する
        $validated['user_id'] = User::where('email', 'test@example.com')->firstOrFail()->id;

        $post = $this->postService->createPost($validated);
        return new PostResource($post);
    }
}
