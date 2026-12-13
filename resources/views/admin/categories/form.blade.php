@extends('layouts.admin')

@section('title', $category->exists ? $category->name : 'Nouvelle catégorie')

@section('content')
    <h1>{{ $category->exists ? $category->name : 'Nouvelle catégorie' }}</h1>
    <form method="post" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if ($category->exists) @method('PUT') @endif
        <label for="name">Nom</label>
        <input id="name" name="name" required value="{{ old('name', $category->name) }}">
        <label for="menu">Menu</label>
        <input id="menu" name="menu" value="{{ old('menu', $category->menu) }}">
        <label for="parent_id">Parent</label>
        <select id="parent_id" name="parent_id">
            <option value="">— Racine —</option>
            @foreach ($parents as $parent)
                <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category->parent_id) === (string) $parent->id)>{{ $parent->name }}</option>
            @endforeach
        </select>
        @if ($category->exists)
            <label for="banner">Bannière</label>
            <input id="banner" name="banner" value="{{ old('banner', $category->banner) }}">
            <label for="description_html">Description</label>
            <textarea id="description_html" name="description_html" rows="8">{{ old('description_html', $category->description_html) }}</textarea>
        @endif
        <button type="submit">Enregistrer</button>
    </form>
    @if ($category->exists)
        <form method="post" action="{{ route('admin.categories.destroy', $category) }}" style="margin-top: 16px">
            @csrf
            @method('DELETE')
            <button type="submit">Supprimer</button>
        </form>
    @endif
@endsection
