@extends('layouts.store')

@section('title', 'Paiement')

@section('content')
    <div class="wrap" style="padding-bottom: 40px">
        <h1 class="page-title">Redirection vers le paiement</h1>
        <p>Vous allez être redirigé vers le prestataire de paiement.</p>
        <form method="post" action="{{ $form['endpoint'] }}">
            @foreach ($form['fields'] as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <button class="btn" type="submit">Continuer</button>
        </form>
    </div>
    <script>document.querySelector('form').submit()</script>
@endsection
