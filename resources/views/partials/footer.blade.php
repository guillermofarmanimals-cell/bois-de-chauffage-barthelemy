@php
    $link = function (string $slug) use ($infoPages) {
        return $infoPages[$slug] ?? null;
    };
    $columns = [
        ['qui-sommes-nous', 'livraison-gratuite'],
        ['que-sont-les-briquettes', 'types-de-charbon', 'meilleur-bois-de-chauffage', 'charbon-mineral-forge'],
        ['biomasse', 'types-de-biomasse', 'mesurer-le-bois', 'que-sont-les-granules'],
    ];
@endphp
<footer class="footer">
    <div class="wrap footer-grid">
        <div class="wood" style="background-image: url('{{ asset('media/wysiwyg/footerBiomasa.jpg') }}')">
            <h3>Service client</h3>
            <a href="tel:{{ $store['phoneTel'] ?? '' }}">{{ $store['phoneDisplay'] ?? '' }}</a>
            <a href="mailto:{{ $store['email'] ?? '' }}">{{ $store['email'] ?? '' }}</a>
        </div>
        <div>
            @foreach ($columns[0] as $slug)
                @if ($page = $link($slug))
                    <a href="{{ route('page', $page) }}">{{ $page->title }}</a>
                @endif
            @endforeach
            <a href="{{ route('contact') }}">Contact</a>
            <a href="{{ route('blog') }}">Actualités</a>
            <a href="{{ route('wishlist') }}">Favoris</a>
            <a href="{{ route('compare') }}">Comparer</a>
            <a href="{{ route('tracking') }}">Suivi de commande</a>
        </div>
        <div>
            @foreach ($columns[1] as $slug)
                @if ($page = $link($slug))
                    <a href="{{ route('page', $page) }}">{{ $page->title }}</a>
                @endif
            @endforeach
        </div>
        <div>
            @foreach ($columns[2] as $slug)
                @if ($page = $link($slug))
                    <a href="{{ route('page', $page) }}">{{ $page->title }}</a>
                @endif
            @endforeach
        </div>
        <div>
            <a href="{{ route('page', 'conditions-generales') }}#empresa">Mentions légales</a>
            <a href="{{ route('page', 'conditions-generales') }}">Conditions générales</a>
            <a href="{{ route('page', 'cookies') }}">Politique de cookies</a>
            <a href="{{ route('page', 'confidentialite') }}">Protection des données</a>
            <a href="{{ route('page', 'formulaire-retractation') }}">Rétractation</a>
            <img src="{{ asset('media/wysiwyg/confianzaOnlineTiendaBiomasa.png') }}" alt="Confianza Online" style="margin-top: 12px; width: 88px">
        </div>
    </div>
    <div class="wrap legal">
        {{ $store['legalName'] ?? '' }} — {{ $store['legalForm'] ?? '' }} — SIREN {{ $store['siren'] ?? '' }} — SIRET {{ $store['siret'] ?? '' }} — N° TVA {{ $store['vatNumber'] ?? '' }} — {{ $store['rcs'] ?? '' }} — EUID {{ $store['euid'] ?? '' }} — {{ $store['address'] ?? '' }}. Boutique en français, entrepôt à {{ $store['warehouse'] ?? '' }}.
    </div>
</footer>
