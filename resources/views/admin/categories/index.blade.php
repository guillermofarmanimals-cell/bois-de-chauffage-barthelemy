@extends('layouts.admin')

@section('title', 'Catégories')

@section('content')
    <h1>Catégories</h1>
    <p><a class="btn" href="{{ route('admin.categories.create') }}">Nouvelle catégorie</a></p>
    <table>
        <thead><tr><th>Nom</th><th>Parent</th><th>Produits</th></tr></thead>
        <tbody>
            @foreach ($categories as $category)
                <tr>
                    <td><a href="{{ route('admin.categories.edit', $category) }}">{{ $category->name }}</a></td>
                    <td>{{ $category->parent->name ?? '—' }}</td>
                    <td>{{ $category->products_count }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
