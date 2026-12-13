@extends('layouts.store')

@section('title', 'Suivi de commande')

@section('content')
    <div class="wrap" style="max-width: 720px; padding-bottom: 40px">
        <h1 class="page-title">Suivi de commande</h1>
        <form class="box" method="post" action="{{ route('tracking.show') }}">
            @csrf
            <label for="number">Numéro de commande</label>
            <input id="number" required name="number" value="{{ old('number', $number) }}">
            <label for="email">E-mail</label>
            <input id="email" required type="email" name="email" value="{{ old('email', $email) }}">
            <button class="btn" type="submit">Rechercher</button>
            @if ($error)
                <p class="error">{{ $error }}</p>
            @endif
        </form>
        @if ($order)
            <div class="box">
                <p>Commande {{ $order->number }} — {{ $order->status }}</p>
                <p>Total {{ format_eur($order->total) }}</p>
                <ul>
                    @foreach ($order->items as $item)
                        <li>{{ $item->name }} × {{ $item->qty }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endsection
