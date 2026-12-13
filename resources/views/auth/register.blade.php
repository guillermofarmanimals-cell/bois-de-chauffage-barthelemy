@extends('layouts.store')

@section('title', 'Créer un compte')

@section('content')
    <div class="wrap" style="max-width: 520px; padding: 20px 0 48px">
        <h1 class="page-title">Créer un compte</h1>
        <form class="box" method="post" action="{{ route('register') }}">
            @csrf
            <label for="name">Nom</label>
            <input id="name" required name="name" value="{{ old('name') }}">
            <label for="email">E-mail</label>
            <input id="email" required type="email" name="email" value="{{ old('email') }}">
            <label for="password">Mot de passe</label>
            <input id="password" required type="password" name="password" minlength="6">
            @foreach ($errors->all() as $error)
                <p class="error">{{ $error }}</p>
            @endforeach
            <button class="btn" type="submit">Créer mon compte</button>
        </form>
    </div>
@endsection
