@extends('layouts.admin')

@section('title', 'Produits')

@section('content')
    <h1>Produits</h1>
    <p><a class="btn" href="{{ route('admin.products.create') }}">Nouveau produit</a></p>
    <table>
        <thead><tr><th>Nom</th><th>SKU</th><th>Prix TTC</th><th>Stock</th><th></th></tr></thead>
        <tbody>
            @foreach ($products as $product)
                <tr>
                    <td><a href="{{ route('admin.products.edit', $product) }}">{{ $product->name }}</a></td>
                    <td>{{ $product->sku }}</td>
                    <td>{{ format_eur($product->price) }}</td>
                    <td>{{ $product->in_stock ? 'Oui' : 'Non' }}</td>
                    <td><a href="{{ route('product', $product) }}">Voir</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
