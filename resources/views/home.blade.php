@extends('layouts.store')

@section('title', $store['metaTitle'] ?? 'Tienda Biomasa')

@section('content')
    <section class="hero" style="background-image: url('{{ $store['hero'] ?? '' }}')">
        <div class="wrap">
            <h1>Tienda Biomasa : bois, charbon, briquettes et granulés</h1>
            <p>pour les particuliers et les entreprises</p>
            <div class="audience">
                <div><img src="{{ asset('media/wysiwyg/iconParticulares.png') }}" alt=""> Particuliers</div>
                <div><img src="{{ asset('media/wysiwyg/iconEmpresas.png') }}" alt=""> Entreprises</div>
            </div>
        </div>
    </section>
    <section class="section">
        <div class="wrap">
            <h2>Professionnels de la biomasse</h2>
            <p class="lead">Nos produits sont le choix idéal pour qui cherche l'efficacité, la confiance et la responsabilité écologique.</p>
            <div class="benefits">
                <div class="benefit"><img src="{{ asset('media/wysiwyg/envioGratuito.png') }}" alt=""><strong>Livraison gratuite en France, en 3 à 5 jours ouvrés</strong></div>
                <div class="benefit"><img src="{{ asset('media/wysiwyg/sinPedidoMinimo.png') }}" alt=""><strong>Sans minimum de commande</strong></div>
                <div class="benefit"><img src="{{ asset('media/wysiwyg/AsesoriamientoGratuito.png') }}" alt=""><strong>Conseil gratuit</strong></div>
                <div class="benefit"><img src="{{ asset('media/wysiwyg/envioEspana.png') }}" alt=""><strong>Livraison gratuite</strong></div>
            </div>
        </div>
    </section>
    <section class="section" style="background: var(--sand)">
        <div class="wrap">
            <h2>Nouveautés</h2>
            <div class="grid">
                @foreach ($featured as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </div>
    </section>
    <section class="section">
        <div class="wrap">
            <h2>Nos clients nous recommandent</h2>
            <div class="reviews">
                @foreach ($reviews as $review)
                    <blockquote class="review">
                        <p>« {{ $review->text }} »</p>
                        <strong>{{ $review->author }}</strong>
                    </blockquote>
                @endforeach
            </div>
        </div>
    </section>
    <section class="section" style="padding-top: 0">
        <div class="wrap">
            <h2>La boutique</h2>
            <div class="cats">
                @foreach ($roots as $category)
                    <a href="{{ route('category', $category) }}">
                        @if ($category->banner)
                            <img src="{{ $category->banner }}" alt="">
                        @endif
                        <span>{{ $category->name }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    <section class="section" style="background: #fff">
        <div class="wrap">
            <h2>Dernières actualités</h2>
            <div class="posts">
                @foreach ($posts as $post)
                    <article>
                        @if ($post->image)
                            <img src="{{ $post->image }}" alt="">
                        @endif
                        <h3><a href="{{ route('blog.show', $post) }}">{{ $post->title }}</a></h3>
                    </article>
                @endforeach
            </div>
            <p style="text-align: center"><a class="btn" href="{{ route('blog') }}">Toutes les actualités</a></p>
        </div>
    </section>
@endsection
