@extends('layouts.blog')

@section('title', '投稿一覧')

@section('content')
    <h1>投稿一覧</h1>

    @auth
    <a href="{{ route('posts.create') }}">新規投稿</a>
    @endauth

    @forelse ($posts as $post)
        <article>
            <h2>
                <a href="{{ route('posts.show', $post) }}">
                    {{ $post->title }}
                </a>
            </h2>
            <p>カテゴリー：{{ $post->category }}</p>
            <p>{{ Str::limit($post->content, 100) }}</p>
            <p>著者：{{ $post->user->name }}</p>
            <p>コメント：{{ $post->comments_count }}件</p>
            <p>いいね：{{ $post->likes_count }}件</p>
            <small>{{ $post->created_at->format('Y年m月d日') }}</small>
        </article>
    @empty
        <p>投稿がありません</p>
    @endforelse

    {{ $posts->links('pagination::default') }}
@endsection
