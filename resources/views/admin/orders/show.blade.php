@extends('layouts.admin')

@section('title', 'Commande '.$order->number)

@section('content')
    <h1>Commande {{ $order->number }}</h1>
    <p>{{ $order->firstname }} {{ $order->lastname }} — {{ $order->email }}</p>
    <p>{{ $order->street }} {{ $order->street2 }}, {{ $order->postcode }} {{ $order->city }} ({{ $order->province }})</p>
    <p>Téléphone {{ $order->phone }} @if ($order->nif) · NIF {{ $order->nif }} @endif</p>
    <ul>
        @foreach ($order->items as $item)
            <li>{{ $item->name }} × {{ $item->qty }} — {{ format_eur($item->line_ttc) }}</li>
        @endforeach
    </ul>
    <p>Livraison {{ $order->shipping_title }} {{ format_eur($order->shipping_amount) }} · TVA {{ format_eur($order->tax) }} · Total {{ format_eur($order->total) }}</p>
    <p>Paiement : {{ $order->payment_method }} ({{ $order->payment_mode }})</p>
    <form method="post" action="{{ route('admin.orders.update', $order) }}">
        @csrf
        @method('PATCH')
        <label for="status">Statut</label>
        <select id="status" name="status">
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected($order->status === $status)>{{ $status }}</option>
            @endforeach
        </select>
        <button type="submit">Mettre à jour</button>
    </form>
@endsection
