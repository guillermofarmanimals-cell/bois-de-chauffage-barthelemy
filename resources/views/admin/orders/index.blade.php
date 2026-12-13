@extends('layouts.admin')

@section('title', 'Commandes')

@section('content')
    <h1>Commandes</h1>
    <table>
        <thead><tr><th>Numéro</th><th>Date</th><th>E-mail</th><th>Total</th><th>Paiement</th><th>Statut</th></tr></thead>
        <tbody>
            @foreach ($orders as $order)
                <tr>
                    <td><a href="{{ route('admin.orders.show', $order) }}">{{ $order->number }}</a></td>
                    <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $order->email }}</td>
                    <td>{{ format_eur($order->total) }}</td>
                    <td>{{ $order->payment_method }}</td>
                    <td>{{ $order->status }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    {{ $orders->links() }}
@endsection
