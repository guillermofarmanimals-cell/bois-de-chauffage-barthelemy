@extends('layouts.store')

@section('title', $category->meta_title ?: $category->name)
@section('description', $category->meta_description ?: $category->name)

@section('content')
    <div class="wrap">
        <div class="crumbs">
            <a href="{{ route('home') }}">Accueil</a> <span>›</span>
            @if ($category->parent)
                <a href="{{ route('category', $category->parent) }}">{{ $category->parent->name }}</a> <span>›</span>
            @endif
            <span>{{ $category->name }}</span>
        </div>
        <h1 class="page-title">{{ $category->name }}</h1>
        <div class="layout">
            <aside class="side">
                <div class="filter">
                    <strong>Acheter par catégorie</strong>
                    @foreach ($sidebar as $item)
                        <a href="{{ route('category', $item) }}">{{ $item->name }} <span>{{ $item->products_count }}</span></a>
                    @endforeach
                </div>
                <div class="side-box">
                    <img src="{{ asset('media/wysiwyg/footerBiomasa.jpg') }}" alt="">
                    <div class="pad">
                        <strong>Service client</strong>
                        <div>{{ $store['phoneDisplay'] ?? '' }}</div>
                        <a href="mailto:{{ $store['email'] ?? '' }}">{{ $store['email'] ?? '' }}</a>
                    </div>
                </div>
                <div class="promo">
                    Livraison offerte dans toute l'Espagne à partir d'une palette
                    <small>* hors îles</small>
                </div>
            </aside>
            <div>
                @if ($category->description_html)
                    <div class="prose">{!! $category->description_html !!}</div>
                @endif
                <div class="toolbar">
                    <span>{{ $products->count() }} article{{ $products->count() > 1 ? 's' : '' }}</span>
                    <form method="get">
                        <select name="tri" aria-label="Trier" onchange="this.form.submit()">
                            <option value="" @selected($sort === '')>Ordre de la boutique</option>
                            <option value="nom" @selected($sort === 'nom')>Nom</option>
                            <option value="prix" @selected($sort === 'prix')>Prix croissant</option>
                            <option value="prix-desc" @selected($sort === 'prix-desc')>Prix décroissant</option>
                        </select>
                    </form>
                </div>
                <div class="grid grid-3">
                    @foreach ($products as $product)
                        @include('partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
