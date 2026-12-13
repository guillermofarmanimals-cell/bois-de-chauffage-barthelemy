<div class="topbar">
    <div class="wrap">
        <a href="{{ $store['whatsapp'] ?? '#' }}" target="_blank" rel="noreferrer">WhatsApp</a>
        <a href="tel:{{ $store['phoneTel'] ?? '' }}">{{ $store['phoneDisplay'] ?? '' }}</a>
        <a href="{{ route('contact') }}">Contact</a>
    </div>
</div>
<header class="header">
    <div class="wrap header-row">
        <button class="icon-btn burger" type="button" aria-label="Menu" data-burger>
            <svg width="22" height="16" viewBox="0 0 22 16" fill="none"><path d="M0 1h22M0 8h22M0 15h22" stroke="white" stroke-width="2"/></svg>
        </button>
        <a href="{{ route('home') }}" class="logo" aria-label="Tienda Biomasa accueil">
            <img src="{{ $store['logo'] ?? '' }}" alt="Tienda Biomasa">
        </a>
        <ul class="nav">
            <li><a href="{{ route('home') }}">Accueil</a></li>
            @foreach ($navCategories as $category)
                <li>
                    <a href="{{ route('category', $category) }}">{{ $category->menu ?: $category->name }}</a>
                    @if ($category->children->isNotEmpty())
                        <div class="submenu">
                            @foreach ($category->children as $child)
                                <a href="{{ route('category', $child) }}">{{ $child->name }}</a>
                            @endforeach
                        </div>
                    @endif
                </li>
            @endforeach
            <li><a href="{{ route('page', 'qui-sommes-nous') }}">Qui sommes-nous</a></li>
        </ul>
        <div class="tools">
            <button class="icon-btn" type="button" aria-label="Rechercher" data-search-toggle>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none"><circle cx="11" cy="11" r="7" stroke="white" stroke-width="2"/><path d="M16 16l5 5" stroke="white" stroke-width="2"/></svg>
            </button>
            <a href="{{ route('account') }}" class="icon-btn" aria-label="Compte">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="3.2" stroke="white" stroke-width="2"/><path d="M5 19c1.5-3 4-4.5 7-4.5S17.5 16 19 19" stroke="white" stroke-width="2" stroke-linecap="round"/></svg>
            </a>
            <div class="tool-wrap">
                <a href="{{ route('cart') }}" class="icon-btn" aria-label="Panier">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M6 7h15l-2 9H8L6 7z" stroke="white" stroke-width="2"/><path d="M6 7L5 4H2" stroke="white" stroke-width="2"/><circle cx="9" cy="20" r="1.4" fill="white"/><circle cx="17" cy="20" r="1.4" fill="white"/></svg>
                    <span class="badge">{{ $cartCount }}</span>
                </a>
                <div class="minicart">
                    @if ($cartPreview === [])
                        <p>Votre panier est vide.</p>
                    @endif
                    @foreach ($cartPreview as $line)
                        <a class="row" href="{{ route('cart') }}">
                            @if ($line['image'])
                                <img src="{{ $line['image'] }}" alt="">
                            @endif
                            <span>{{ $line['name'] }}<br><b>{{ format_eur($line['price']) }}</b> × {{ $line['qty'] }}</span>
                        </a>
                    @endforeach
                    <a class="btn block" href="{{ route('cart') }}">Voir le panier</a>
                </div>
            </div>
        </div>
    </div>
    <div class="search-panel">
        <form class="wrap" action="{{ route('search') }}" method="get">
            <input name="q" value="{{ request('q') }}" placeholder="Rechercher du bois, du charbon, des granulés…" aria-label="Recherche">
            <button class="btn" type="submit">Rechercher</button>
        </form>
    </div>
</header>
