@php
    $store = $store ?? \App\Models\Setting::fallbackStore();
    $navCategories = $navCategories ?? collect();
    $infoPages = $infoPages ?? collect();
    $cartCount = $cartCount ?? 0;
    $cartPreview = $cartPreview ?? [];
    $wishlistSlugs = $wishlistSlugs ?? [];
    $compareSlugs = $compareSlugs ?? [];
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', ($store['metaTitle'] ?? 'Tienda Biomasa')) | Tienda Biomasa</title>
    <meta name="description" content="@yield('description', $store['metaDescription'] ?? '')">
    <meta name="robots" content="{{ config('shop.indexable') ? 'index,follow' : 'noindex,nofollow' }}">
    <link rel="icon" href="{{ $store['favicon'] ?? '/media/favicon/default/favicon.ico' }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @include('partials.header')
    <main>
        @yield('content')
    </main>
    @include('partials.footer')
    @include('partials.cookie')
    <a class="help" href="{{ route('contact') }}">Aide</a>
</body>
</html>
