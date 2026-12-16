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
    <link rel="icon" type="image/png" sizes="32x32" href="/media/favicon/default/favicon.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/media/favicon/default/apple-touch-icon.png">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $store['legalName'] ?? '',
            'legalName' => $store['legalName'] ?? '',
            'alternateName' => array_values(array_filter([$store['name'] ?? null, $store['tradeName'] ?? null])),
            'vatID' => $store['vatNumber'] ?? '',
            'taxID' => $store['siren'] ?? '',
            'identifier' => [
                ['@type' => 'PropertyValue', 'name' => 'SIREN', 'value' => $store['siren'] ?? ''],
                ['@type' => 'PropertyValue', 'name' => 'SIRET', 'value' => $store['siret'] ?? ''],
                ['@type' => 'PropertyValue', 'name' => 'EUID', 'value' => $store['euid'] ?? ''],
                ['@type' => 'PropertyValue', 'name' => 'RCS', 'value' => $store['rcs'] ?? ''],
                ['@type' => 'PropertyValue', 'name' => 'legalForm', 'value' => $store['legalForm'] ?? ''],
            ],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => 'LE BOURG',
                'postalCode' => '12550',
                'addressLocality' => 'SAINT-JUERY',
                'addressCountry' => 'FR',
            ],
            'email' => $store['email'] ?? 'info@boisdechauffagebarthelemy.fr',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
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
