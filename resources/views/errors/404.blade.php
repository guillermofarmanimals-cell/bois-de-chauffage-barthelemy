@extends('layouts.store')

@section('title', 'Page introuvable')

@section('content')
    <div class="wrap empty">
        <h1 class="page-title">Page introuvable</h1>
        <p>Cette adresse n'existe pas dans la boutique.</p>
        <a class="btn" href="{{ route('home') }}">Retour à l'accueil</a>
    </div>
@endsection
