@extends('layouts.store')

@section('title', 'Compte')

@section('content')
    @if (! $user)
        <div class="wrap" style="padding: 24px 0 48px">
            <h1 class="page-title">Compte</h1>
            <p>Connectez-vous pour voir vos commandes.</p>
            <a class="btn" href="{{ route('login') }}">Connexion</a>
        </div>
    @else
        <div class="wrap account-grid">
            <aside>
                <strong>{{ $user->name }}</strong>
                <p>{{ $user->email }}</p>
                @if ($user->is_admin)
                    <p><a href="{{ route('admin.dashboard') }}">Administration</a></p>
                @endif
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn light" type="submit">Se déconnecter</button>
                </form>
            </aside>
            <div>
                <h1 class="page-title">Mes commandes</h1>
                @if ($orders->isEmpty())
                    <p>Aucune commande pour le moment.</p>
                @endif
                @foreach ($orders as $order)
                    <div class="box">
                        <strong>Commande {{ $order->number }}</strong>
                        <div>{{ $order->created_at->locale('fr')->isoFormat('LL') }} — {{ $order->status }}</div>
                        <div>{{ format_eur($order->total) }}</div>
                        <a href="{{ route('checkout.confirmation', ['order' => $order->number]) }}">Détail</a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endsection
