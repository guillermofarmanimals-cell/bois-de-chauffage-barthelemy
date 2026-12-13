@extends('layouts.admin')

@section('title', $post->exists ? $post->title : 'Nouvel article')

@section('content')
    <h1>{{ $post->exists ? 'Modifier l\'article' : 'Nouvel article' }}</h1>
    <form method="post" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}">
        @csrf
        @if ($post->exists) @method('PUT') @endif
        <label for="title">Titre</label>
        <input id="title" name="title" required value="{{ old('title', $post->title) }}">
        @unless ($post->exists)
            <label for="slug">Slug</label>
            <input id="slug" name="slug" value="{{ old('slug') }}">
        @endunless
        <label for="date_label">Date affichée</label>
        <input id="date_label" name="date_label" value="{{ old('date_label', $post->date_label) }}">
        <label for="image">Image</label>
        <input id="image" name="image" value="{{ old('image', $post->image) }}">
        <label for="html">Contenu</label>
        <textarea id="html" name="html" rows="14">{{ old('html', $post->html) }}</textarea>
        <button type="submit">Enregistrer</button>
    </form>
    @if ($post->exists)
        <form method="post" action="{{ route('admin.posts.destroy', $post) }}" style="margin-top: 16px">
            @csrf
            @method('DELETE')
            <button type="submit">Supprimer</button>
        </form>
    @endif
@endsection
