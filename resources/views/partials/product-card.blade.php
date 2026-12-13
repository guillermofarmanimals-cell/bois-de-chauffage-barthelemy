@php
    $tier = $product->tiers->sortBy('unit_price')->first();
    $image = $product->images->first();
    $from = $product->variants->isNotEmpty() ? (float) $product->variants->min('price') : null;
    $wished = in_array($product->slug, $wishlistSlugs ?? [], true);
@endphp
<article class="card">
    <a href="{{ route('product', $product) }}" class="photo">
        @if ($image)
            <img src="{{ $image->src }}" alt="{{ $image->alt ?: $product->name }}">
        @endif
    </a>
    <div class="body">
        <h3><a href="{{ route('product', $product) }}">{{ $product->name }}</a></h3>
        <div class="price">
            @if ($from !== null)
                À partir de {{ format_eur($from) }}
            @else
                {{ format_eur($product->price) }}
            @endif
            @if ($tier)
                <small>À la palette : {{ format_eur($tier->unit_price) }}</small>
            @endif
        </div>
        @if ($product->variants->isNotEmpty())
            @foreach ($product->variants as $variant)
                <form method="post" action="{{ route('cart.add') }}">
                    @csrf
                    <input type="hidden" name="slug" value="{{ $product->slug }}">
                    <input type="hidden" name="variant_id" value="{{ $variant->external_id }}">
                    <input type="hidden" name="qty" value="1">
                    <button class="btn light" type="submit">Palette {{ $variant->label }} · {{ format_eur($variant->price) }}</button>
                </form>
            @endforeach
        @else
            <form method="post" action="{{ route('cart.add') }}">
                @csrf
                <input type="hidden" name="slug" value="{{ $product->slug }}">
                <input type="hidden" name="qty" value="1">
                <button class="btn" type="submit">Ajouter au panier</button>
            </form>
        @endif
        <form method="post" action="{{ route('wishlist.toggle') }}">
            @csrf
            <input type="hidden" name="slug" value="{{ $product->slug }}">
            <button class="btn light" type="submit">{{ $wished ? 'Dans les favoris' : 'Ajouter aux favoris' }}</button>
        </form>
    </div>
</article>
