@extends('layouts.store')

@section('title', 'Recherche')

@section('content')
    <div class="wrap" style="padding-bottom: 40px">
        <h1 class="page-title">Recherche @if ($query) « {{ $query }} » @endif</h1>
        <p>{{ $products->count() }} résultat{{ $products->count() > 1 ? 's' : '' }}</p>
        <div class="grid">
            @foreach ($products as $product)
                @include('partials.product-card', ['product' => $product])
            @endforeach
        </div>
    </div>
@endsection
