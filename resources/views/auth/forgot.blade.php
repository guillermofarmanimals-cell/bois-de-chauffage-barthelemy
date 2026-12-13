@extends('layouts.store')

@section('title', 'Mot de passe oublié')

@section('content')
    <div class="wrap" style="max-width: 560px; padding: 20px 0 48px">
        <h1 class="page-title">Mot de passe oublié</h1>
        <form class="box" method="post" action="{{ route('password.email') }}">
            @csrf
            <label for="email">E-mail</label>
            <input id="email" required type="email" name="email" value="{{ old('email') }}">
            <button class="btn" type="submit">Demander un rappel</button>
            @if (session('status'))
                <p class="ok">{{ session('status') }}</p>
            @endif
        </form>
    </div>
@endsection
