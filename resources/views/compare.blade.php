@extends('layouts.store')

@section('title', 'Comparer')

@section('content')
    <div class="wrap" style="padding-bottom: 40px">
        <h1 class="page-title">Comparer</h1>
        @if ($products->isEmpty())
            <p>Aucun produit à comparer. Ajoutez-en depuis une fiche produit (4 maximum).</p>
        @endif
        <div class="grid">
            @foreach ($products as $product)
                <article class="card">
                    <a href="{{ route('product', $product) }}" class="photo">
                        @if ($image = $product->images->first())
                            <img src="{{ $image->src }}" alt="{{ $product->name }}">
                        @endif
                    </a>
                    <div class="body">
                        <h3><a href="{{ route('product', $product) }}">{{ $product->name }}</a></h3>
                        <div class="price">{{ format_eur($product->price) }}</div>
                        <p>Poids : {{ $product->weight_kg ? $product->weight_kg.' kg' : '—' }}</p>
                        <form method="post" action="{{ route('compare.toggle') }}">
                            @csrf
                            <input type="hidden" name="slug" value="{{ $product->slug }}">
                            <button class="btn light" type="submit">Retirer</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
@endsection
