@extends('layouts.admin')

@section('title', $product->exists ? $product->name : 'Nouveau produit')

@section('content')
    <h1>{{ $product->exists ? 'Modifier le produit' : 'Nouveau produit' }}</h1>
    <form method="post" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}">
        @csrf
        @if ($product->exists)
            @method('PUT')
        @endif
        <label for="name">Nom</label>
        <input id="name" name="name" required value="{{ old('name', $product->name) }}">
        @unless ($product->exists)
            <label for="slug">Slug (optionnel)</label>
            <input id="slug" name="slug" value="{{ old('slug') }}">
        @endunless
        <label for="sku">SKU</label>
        <input id="sku" name="sku" value="{{ old('sku', $product->sku) }}">
        <label for="price">Prix TTC</label>
        <input id="price" name="price" type="number" step="0.0001" required value="{{ old('price', $product->price) }}">
        <label for="weight_kg">Poids (kg)</label>
        <input id="weight_kg" name="weight_kg" type="number" step="0.01" value="{{ old('weight_kg', $product->weight_kg) }}">
        <label><input type="checkbox" name="in_stock" value="1" @checked(old('in_stock', $product->exists ? $product->in_stock : true))> En stock</label>
        <label for="short_html">Résumé</label>
        <textarea id="short_html" name="short_html" rows="4">{{ old('short_html', $product->short_html) }}</textarea>
        <label for="description_html">Description</label>
        <textarea id="description_html" name="description_html" rows="10">{{ old('description_html', $product->description_html) }}</textarea>
        <button type="submit">Enregistrer</button>
    </form>
    @if ($product->exists)
        <form method="post" action="{{ route('admin.products.destroy', $product) }}" style="margin-top: 16px" onsubmit="return confirm('Supprimer ce produit ?')">
            @csrf
            @method('DELETE')
            <button type="submit">Supprimer</button>
        </form>
    @endif
@endsection
