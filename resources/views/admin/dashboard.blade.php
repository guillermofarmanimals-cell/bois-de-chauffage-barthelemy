@extends('layouts.admin')

@section('title', 'Tableau de bord')

@section('content')
    <h1>Tableau de bord</h1>
    <p>{{ $products }} produits · {{ $orders }} commandes · {{ $messages }} messages</p>
    <h2>Commandes récentes</h2>
    <table>
        <thead><tr><th>Numéro</th><th>Client</th><th>Total</th><th>Statut</th></tr></thead>
        <tbody>
            @foreach ($recentOrders as $order)
                <tr>
                    <td><a href="{{ route('admin.orders.show', $order) }}">{{ $order->number }}</a></td>
                    <td>{{ $order->email }}</td>
                    <td>{{ format_eur($order->total) }}</td>
                    <td>{{ $order->status }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
