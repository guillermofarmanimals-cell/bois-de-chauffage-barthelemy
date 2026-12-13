@extends('layouts.store')

@section('title', 'Commande '.$number)

@section('content')
    <div class="wrap" style="padding-bottom: 40px; max-width: 820px">
        <h1 class="page-title">Commande {{ $number }}</h1>
        @if (session('error'))
            <p class="error">{{ session('error') }}</p>
        @endif
        @if (! $order)
            <form class="box" method="post" action="{{ route('checkout.lookup') }}">
                @csrf
                <p>Indiquez l'e-mail utilisé pour la commande afin d'afficher le récapitulatif.</p>
                <input type="hidden" name="order" value="{{ $number }}">
                <label for="email">E-mail</label>
                <input id="email" type="email" required name="email" value="{{ old('email', $email) }}">
                @if ($error)
                    <p class="error">{{ $error }}</p>
                @endif
                @foreach ($errors->all() as $message)
                    <p class="error">{{ $message }}</p>
                @endforeach
                <button class="btn" type="submit">Voir la commande</button>
            </form>
        @else
            <div class="box">
                <p class="ok">Commande {{ $order->number }} — {{ $order->status }}.</p>
                @if ($order->payment_mode === 'demo')
                    <p class="demo">Paiement simulé : aucun montant n'a été débité.</p>
                @endif
                @if ($order->payment_method === 'banktransfer')
                    <p>
                        Virement bancaire à l'ordre de {{ $order->bank_holder ?: config('shop.bank.holder') }}.
                        @if ($order->bank_iban)
                            IBAN {{ $order->bank_iban }} @if ($order->bank_bic) · BIC {{ $order->bank_bic }} @endif.
                        @else
                            Les coordonnées bancaires ne sont pas encore renseignées (BANK_IBAN).
                        @endif
                        Indiquez la référence {{ $order->number }}.
                    </p>
                @endif
                @if ($order->payment_method === 'cashondelivery')
                    <p>Vous réglerez {{ format_eur($order->total) }} à la livraison (contre-remboursement).</p>
                @endif
                <div class="totals">
                    @foreach ($order->items as $item)
                        <div><span>{{ $item->name }} × {{ $item->qty }}</span><span>{{ format_eur($item->line_ttc) }}</span></div>
                    @endforeach
                    <div><span>Livraison</span><span>{{ $order->shipping_title }} · {{ format_eur($order->shipping_amount) }}</span></div>
                    <div><span>TVA</span><span>{{ format_eur($order->tax) }}</span></div>
                    <div class="grand"><span>Total</span><span>{{ format_eur($order->total) }}</span></div>
                </div>
                <p>Un exemplaire est enregistré sur le serveur. <a href="{{ route('home') }}">Retour à la boutique</a></p>
            </div>
        @endif
    </div>
@endsection
