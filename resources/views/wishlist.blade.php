@extends('layouts.store')

@section('title', 'Favoris')

@section('content')
    <div class="wrap" style="padding-bottom: 40px">
        <h1 class="page-title">Favoris</h1>
        @if ($products->isEmpty())
            <p>Votre liste de favoris est vide.</p>
        @endif
        <div class="grid">
            @foreach ($products as $product)
                @include('partials.product-card', ['product' => $product])
            @endforeach
        </div>
    </div>
@endsection
