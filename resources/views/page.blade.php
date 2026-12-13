@extends('layouts.store')

@section('title', $page->meta_title ?: $page->title)
@section('description', $page->meta_description ?: $page->title)

@section('content')
    <div class="wrap prose" style="padding-bottom: 40px">
        <div class="crumbs"><a href="{{ route('home') }}">Accueil</a> <span>›</span> <span>{{ $page->title }}</span></div>
        <h1 class="page-title">{{ $page->title }}</h1>
        <div>{!! $page->html !!}</div>
        @if ($page->slug === 'formulaire-retractation')
            <p>Pour exercer votre rétractation, écrivez-nous via la page <a href="{{ route('contact') }}">Contact</a> en indiquant le numéro de commande.</p>
        @endif
        @if ($page->slug === 'suivi-commande')
            <p>Retrouvez une commande avec son numéro et l'e-mail utilisé sur la page <a href="{{ route('tracking') }}">suivi de commande</a>.</p>
        @endif
    </div>
@endsection
