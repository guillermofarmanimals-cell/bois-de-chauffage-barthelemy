@extends('layouts.store')

@section('title', 'Contact')

@section('content')
    <div class="wrap" style="max-width: 720px; padding-bottom: 40px">
        <h1 class="page-title">Contactez-nous</h1>
        <p>{{ \App\Models\Setting::legalNotice() }}.</p>
        <p>Service client : <a href="mailto:{{ $store['email'] ?? 'info@boisdechauffagebarthelemy.fr' }}">{{ $store['email'] ?? 'info@boisdechauffagebarthelemy.fr' }}</a></p>
        <p>Adresse : {{ $store['address'] ?? 'LE BOURG, 12550 SAINT-JUERY (France)' }}.</p>
        <form class="box" method="post" action="{{ route('contact.store') }}">
            @csrf
            <label for="name">Nom</label>
            <input id="name" required name="name" value="{{ old('name') }}">
            <label for="email">E-mail</label>
            <input id="email" required type="email" name="email" value="{{ old('email') }}">
            <label for="phone">Téléphone</label>
            <input id="phone" name="phone" value="{{ old('phone') }}">
            <label for="message">Message</label>
            <textarea id="message" required name="message" rows="5">{{ old('message') }}</textarea>
            @foreach ($errors->all() as $error)
                <p class="error">{{ $error }}</p>
            @endforeach
            @if (session('status'))
                <p class="ok">{{ session('status') }}</p>
            @endif
            <button class="btn" type="submit">Envoyer</button>
        </form>
    </div>
@endsection
