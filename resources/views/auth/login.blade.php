@extends('layouts.store')

@section('title', 'Connexion')

@section('content')
    <div class="wrap" style="max-width: 480px; padding: 20px 0 48px">
        <h1 class="page-title">Connexion</h1>
        <p class="demo">Compte de démonstration : demo@boutique-biomasse.fr / demo1234</p>
        <form class="box" method="post" action="{{ route('login') }}">
            @csrf
            <label for="email">E-mail</label>
            <input id="email" type="email" required name="email" value="{{ old('email', 'demo@boutique-biomasse.fr') }}">
            <label for="password">Mot de passe</label>
            <input id="password" type="password" required name="password">
            @foreach ($errors->all() as $error)
                <p class="error">{{ $error }}</p>
            @endforeach
            <button class="btn" type="submit">Se connecter</button>
            <p><a href="{{ route('register') }}">Créer un compte</a></p>
            <p><a href="{{ route('password.request') }}">Mot de passe oublié</a></p>
        </form>
    </div>
@endsection
