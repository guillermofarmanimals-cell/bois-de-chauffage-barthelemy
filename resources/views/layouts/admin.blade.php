<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Administration') — Tienda Biomasa</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('media/favicon/default/favicon.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('media/favicon/default/apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <style>
        body { margin: 0; font-family: Poppins, sans-serif; background: #f6f1ea; color: #222; }
        a { color: #472200; }
        .bar { background: #472200; color: #fff; display: flex; gap: 16px; align-items: center; padding: 12px 20px; }
        .bar a { color: #fff; text-decoration: none; font-weight: 600; }
        main { max-width: 1100px; margin: 0 auto; padding: 20px; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid #e6e0d8; vertical-align: top; }
        input, textarea, select { width: 100%; padding: 8px; margin: 4px 0 12px; box-sizing: border-box; }
        button, .btn { background: #472200; color: #fff; border: 0; border-radius: 8px; padding: 8px 12px; cursor: pointer; text-decoration: none; display: inline-block; }
        .ok { background: #f3f8e8; padding: 8px; }
        .error { background: #fdecea; padding: 8px; }
        label { font-size: 13px; }
    </style>
</head>
<body>
    <div class="bar">
        <strong>Administration</strong>
        <a href="{{ route('admin.dashboard') }}">Tableau de bord</a>
        <a href="{{ route('admin.products.index') }}">Produits</a>
        <a href="{{ route('admin.categories.index') }}">Catégories</a>
        <a href="{{ route('admin.orders.index') }}">Commandes</a>
        <a href="{{ route('admin.posts.index') }}">Articles</a>
        <a href="{{ route('admin.messages') }}">Messages</a>
        <a href="{{ route('home') }}">Boutique</a>
        <form method="post" action="{{ route('logout') }}" style="margin-left: auto">
            @csrf
            <button type="submit">Déconnexion</button>
        </form>
    </div>
    <main>
        @if (session('status'))
            <p class="ok">{{ session('status') }}</p>
        @endif
        @foreach ($errors->all() as $error)
            <p class="error">{{ $error }}</p>
        @endforeach
        @yield('content')
    </main>
</body>
</html>
