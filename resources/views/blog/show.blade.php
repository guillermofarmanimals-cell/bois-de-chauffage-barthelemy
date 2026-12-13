@extends('layouts.store')

@section('title', $post->meta_title ?: $post->title)

@section('content')
    <article class="wrap prose" style="padding-bottom: 48px">
        <div class="crumbs"><a href="{{ route('blog') }}">Actualités</a> <span>›</span> <span>{{ $post->title }}</span></div>
        <h1 class="page-title">{{ $post->title }}</h1>
        @if ($post->date_label)
            <p class="sku">{{ $post->date_label }}</p>
        @endif
        @if ($post->image)
            <img src="{{ $post->image }}" alt="" style="border-radius: 12px; max-height: 420px; object-fit: cover; width: 100%">
        @endif
        <div>{!! $post->html !!}</div>
    </article>
@endsection
