@extends('layouts.store')

@section('title', 'Panier')

@section('content')
    <div class="wrap" style="padding-bottom: 40px">
        <h1 class="page-title">Panier</h1>
        @if (! $summary || $summary['lines'] === [])
            <div class="empty">
                <p>Votre panier est vide.</p>
                <a class="btn" href="{{ route('home') }}">Continuer mes achats</a>
            </div>
        @else
            <div class="checkout">
                <table class="cart-table">
                    <thead>
                        <tr><th>Article</th><th>Prix</th><th>Qté</th><th>Sous-total</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($summary['lines'] as $line)
                            <tr>
                                <td>
                                    <a href="{{ route('product', $line['slug']) }}" style="display: flex; gap: 10px; align-items: center">
                                        @if ($line['image'])
                                            <img src="{{ $line['image'] }}" alt="">
                                        @endif
                                        <span>{{ $line['name'] }}</span>
                                    </a>
                                </td>
                                <td>{{ format_eur($line['unitPrice']) }}</td>
                                <td>
                                    <form method="post" action="{{ route('cart.update') }}">
                                        @csrf
                                        <input type="hidden" name="slug" value="{{ $line['slug'] }}">
                                        <input type="hidden" name="variant_id" value="{{ $line['variantId'] }}">
                                        <input aria-label="Quantité {{ $line['name'] }}" type="number" min="1" name="qty" value="{{ $line['qty'] }}" style="width: 72px" onchange="this.form.submit()">
                                    </form>
                                </td>
                                <td>{{ format_eur($line['lineTtc']) }}</td>
                                <td>
                                    <form method="post" action="{{ route('cart.remove') }}">
                                        @csrf
                                        <input type="hidden" name="slug" value="{{ $line['slug'] }}">
                                        <input type="hidden" name="variant_id" value="{{ $line['variantId'] }}">
                                        <button class="btn light" type="submit">Retirer</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <aside>
                    <div class="box">
                        <h2>Code promo</h2>
                        <form method="get" action="{{ route('cart') }}">
                            <input name="coupon" value="{{ $coupon }}" placeholder="Code promo" aria-label="Code promo">
                            <button class="btn light" type="submit" style="margin-top: 8px">Appliquer</button>
                        </form>
                        @if ($error)
                            <p class="error">{{ $error }}</p>
                        @endif
                        <div class="totals">
                            <div><span>Sous-total HT</span><span>{{ format_eur($summary['itemsHt']) }}</span></div>
                            @if ($summary['discountHt'] > 0)
                                <div><span>Remise</span><span>-{{ format_eur($summary['discountHt']) }}</span></div>
                            @endif
                            <div><span>TVA 21 %</span><span>{{ format_eur($summary['tax']) }}</span></div>
                            <div class="grand"><span>Total</span><span>{{ format_eur($summary['total']) }}</span></div>
                        </div>
                        <p class="sku">La livraison est calculée à l'étape suivante, selon la province.</p>
                        <a class="btn block" href="{{ route('checkout', ['coupon' => $coupon]) }}">Valider la commande</a>
                    </div>
                </aside>
            </div>
        @endif
    </div>
@endsection
