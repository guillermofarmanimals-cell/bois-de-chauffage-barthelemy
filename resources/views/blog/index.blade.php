@extends('layouts.store')

@section('title', 'Actualités')

@section('content')
    <div class="wrap" style="padding-bottom: 40px">
        <h1 class="page-title">Actualités</h1>
        <div class="posts">
            @foreach ($posts as $post)
                <article>
                    @if ($post->image)
                        <img src="{{ $post->image }}" alt="">
                    @endif
                    <h2><a href="{{ route('blog.show', $post) }}">{{ $post->title }}</a></h2>
                    @if ($post->date_label)
                        <p class="sku">{{ $post->date_label }}</p>
                    @endif
                </article>
            @endforeach
        </div>
    </div>
@endsection
