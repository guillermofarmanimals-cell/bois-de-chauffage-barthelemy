@extends('layouts.admin')

@section('title', 'Messages')

@section('content')
    <h1>Messages de contact</h1>
    @forelse ($messages as $message)
        <article style="background: #fff; padding: 12px; margin-bottom: 12px; border-radius: 8px">
            <strong>{{ $message->name }}</strong> — {{ $message->email }}
            @if ($message->phone) · {{ $message->phone }} @endif
            <div>{{ $message->created_at->format('d/m/Y H:i') }}</div>
            <p>{{ $message->message }}</p>
        </article>
    @empty
        <p>Aucun message.</p>
    @endforelse
@endsection
