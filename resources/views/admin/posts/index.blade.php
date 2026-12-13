@extends('layouts.admin')

@section('title', 'Articles')

@section('content')
    <h1>Articles</h1>
    <p><a class="btn" href="{{ route('admin.posts.create') }}">Nouvel article</a></p>
    <table>
        <tbody>
            @foreach ($posts as $post)
                <tr>
                    <td><a href="{{ route('admin.posts.edit', $post) }}">{{ $post->title }}</a></td>
                    <td>{{ $post->date_label }}</td>
                    <td><a href="{{ route('blog.show', $post) }}">Voir</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
