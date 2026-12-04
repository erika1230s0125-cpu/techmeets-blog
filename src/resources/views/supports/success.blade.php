@extends('layouts.blog')

@section('title', '応援ありがとうございました！')

@section('content')
    <h1>応援ありがとうございました！</h1>
    <a href="{{ route('posts.index') }}">記事一覧に戻る</a>
@endsection
