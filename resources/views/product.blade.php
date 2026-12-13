@extends('layouts.store')

@section('title', $product->meta_title ?: $product->name)
@section('description', $product->meta_description ?: $product->name)

@section('content')
    @php
        $firstVariant = $product->variants->first();
        $gallery = ($firstVariant && ! empty($firstVariant->images)) ? $firstVariant->images : $product->images->pluck('src')->all();
        $unit = $firstVariant ? (float) $firstVariant->price : (float) $product->price;
        $sku = $firstVariant->sku ?? $product->sku;
    @endphp
    <div class="wrap">
        <div class="crumbs">
            <a href="{{ route('home') }}">Accueil</a>
            @if ($parent)
                <span>›</span><a href="{{ route('category', $parent) }}">{{ $parent->name }}</a>
            @endif
            @if ($category)
                <span>›</span><a href="{{ route('category', $category) }}">{{ $category->name }}</a>
            @endif
            <span>›</span><span>{{ $product->name }}</span>
        </div>
        <div class="product">
            <div class="gallery" data-gallery>
                <div class="main">
                    @if (! empty($gallery[0]))
                        <img data-main src="{{ $gallery[0] }}" alt="{{ $product->name }}">
                    @endif
                </div>
                @if (count($gallery) > 1)
                    <div class="thumbs" data-thumbs>
                        @foreach ($gallery as $index => $src)
                            <button type="button" data-thumb data-src="{{ $src }}" aria-label="Photo {{ $index + 1 }}">
                                <img src="{{ $src }}" alt="">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
            <div>
                <h1>{{ $product->name }}</h1>
                <p class="price" data-unit-price>{{ format_eur($unit) }}</p>
                @if ($product->short_html)
                    <div class="prose">{!! $product->short_html !!}</div>
                @endif
                <p class="stock">DISPONIBILITÉ : <b>{{ $product->in_stock ? 'DISPONIBLE' : 'RUPTURE' }}</b></p>
                <p class="sku" data-sku>CODE-BARRES : {{ $sku }}</p>
                @if ($product->tiers->isNotEmpty())
                    <p class="notice">Achetez par palette, c'est moins cher et <span>la livraison est offerte</span></p>
                    <p>Acheter par palettes :</p>
                    @foreach ($product->tiers as $tier)
                        @php
                            $save = (float) $product->price > 0 ? (int) round((1 - ((float) $tier->unit_price / (float) $product->price)) * 100) : 0;
                        @endphp
                        <form method="post" action="{{ route('cart.add') }}">
                            @csrf
                            <input type="hidden" name="slug" value="{{ $product->slug }}">
                            <input type="hidden" name="qty" value="{{ $tier->qty }}">
                            <button class="tier" type="submit">
                                <span>
                                    <b>PALETTE {{ $tier->qty }} UNITÉS</b>
                                    <small style="display: block">Livraison offerte en péninsule</small>
                                </span>
                                <span class="right">
                                    {{ format_eur($tier->unit_price) }}
                                    <small>Prix à l'unité{{ $save > 0 ? ' · vous économisez '.$save.' %' : '' }}</small>
                                </span>
                            </button>
                        </form>
                    @endforeach
                @endif
                <form method="post" action="{{ route('cart.add') }}" id="buy-form">
                    @csrf
                    <input type="hidden" name="slug" value="{{ $product->slug }}">
                    @if ($product->variants->isNotEmpty())
                        <label>
                            {{ $product->variants->first()->attribute ?: 'Option' }}
                            <select name="variant_id" data-variant-select>
                                @foreach ($product->variants as $variant)
                                    <option
                                        value="{{ $variant->external_id }}"
                                        data-price="{{ format_eur($variant->price) }}"
                                        data-sku="{{ $variant->sku }}"
                                        data-images='@json($variant->images ?? [])'
                                    >{{ $variant->label }} — {{ format_eur($variant->price) }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                    <p>Acheter à l'unité :</p>
                    <div class="qty-row">
                        <input
                            type="number"
                            name="qty"
                            min="1"
                            max="999"
                            value="1"
                            aria-label="Quantité"
                            data-qty
                            data-base="{{ $product->price }}"
                            data-tiers='@json($product->tiers->map(fn ($tier) => ['qty' => (int) $tier->qty, 'unitPrice' => (float) $tier->unit_price])->values())'
                        >
                        <button class="btn" type="submit" @disabled(! $product->in_stock)>Ajouter au panier</button>
                    </div>
                </form>
                <div class="qty-row">
                    <form method="post" action="{{ route('wishlist.toggle') }}">
                        @csrf
                        <input type="hidden" name="slug" value="{{ $product->slug }}">
                        <button class="btn light" type="submit">Favoris</button>
                    </form>
                    <form method="post" action="{{ route('compare.toggle') }}">
                        @csrf
                        <input type="hidden" name="slug" value="{{ $product->slug }}">
                        <button class="btn light" type="submit">Comparer</button>
                    </form>
                </div>
                @if (session('status'))
                    <p class="ok">{{ session('status') }}</p>
                @endif
                @if ($errors->any())
                    <p class="error">{{ $errors->first() }}</p>
                @endif
            </div>
        </div>
        @if ($product->description_html)
            <div class="prose">{!! $product->description_html !!}</div>
        @endif
        @if ($product->attributes->isNotEmpty())
            <table class="cart-table">
                <tbody>
                    @foreach ($product->attributes as $attribute)
                        <tr><th>{{ $attribute->label }}</th><td>{{ $attribute->value }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        @if ($product->related->isNotEmpty())
            <section class="section">
                <h2>Produits associés</h2>
                <div class="grid">
                    @foreach ($product->related->take(4) as $related)
                        @include('partials.product-card', ['product' => $related])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
