@extends('layouts.store')

@section('title', 'Passer commande')

@section('content')
    <div class="wrap">
        <h1 class="page-title">Passer commande</h1>
        @if (! $summary)
            <div class="empty">
                <p>Votre panier est vide.</p>
                <a class="btn" href="{{ route('home') }}">Continuer mes achats</a>
            </div>
        @else
            <p class="demo">Mode démonstration : sans clés de paiement dans l'environnement, la commande est enregistrée et aucun débit n'est effectué. Carte, PayPal et Bizum se branchent via les variables d'environnement.</p>
            @if ($cancelled)
                <p class="error">{{ $cancelled }}</p>
            @endif
            <form class="checkout" method="post" action="{{ route('checkout.store') }}">
                @csrf
                <input type="hidden" name="intent" value="place">
                <div>
                    <div class="box">
                        <h2>Adresse de livraison</h2>
                        <label for="email">Adresse e-mail</label>
                        <input id="email" required type="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}" autocomplete="email">
                        <label class="check"><input type="checkbox" name="create_account" value="1" @checked(old('create_account')) @disabled(auth()->check())> Créer un compte après le paiement</label>
                        @if (! auth()->check())
                            <label for="password">Mot de passe</label>
                            <input id="password" type="password" name="password" minlength="6" autocomplete="new-password">
                        @endif
                        <div class="row2">
                            <div>
                                <label for="firstname">Prénom</label>
                                <input id="firstname" required name="firstname" value="{{ old('firstname') }}" autocomplete="given-name">
                            </div>
                            <div>
                                <label for="lastname">Nom</label>
                                <input id="lastname" required name="lastname" value="{{ old('lastname') }}" autocomplete="family-name">
                            </div>
                        </div>
                        <label for="company">Société</label>
                        <input id="company" name="company" value="{{ old('company') }}" autocomplete="organization">
                        <label for="street">Adresse</label>
                        <input id="street" required name="street" value="{{ old('street') }}" autocomplete="address-line1">
                        <label for="street2">Adresse, ligne 2</label>
                        <input id="street2" name="street2" value="{{ old('street2') }}" autocomplete="address-line2">
                        <label>Pays</label>
                        <input value="Espagne" readonly>
                        <label for="province">Province</label>
                        <select id="province" required name="province" data-province>
                            @foreach ($provinces as $province)
                                <option value="{{ $province['name'] }}" @selected(old('province', 'Castellon') === $province['name'])>{{ $province['name'] }}</option>
                            @endforeach
                        </select>
                        <div class="row2">
                            <div>
                                <label for="city">Ville</label>
                                <input id="city" required name="city" value="{{ old('city') }}" autocomplete="address-level2">
                            </div>
                            <div>
                                <label for="postcode">Code postal</label>
                                <input id="postcode" required name="postcode" value="{{ old('postcode') }}" autocomplete="postal-code">
                            </div>
                        </div>
                        <div class="row2">
                            <div>
                                <label for="phone">Téléphone</label>
                                <input id="phone" required type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel">
                            </div>
                            <div>
                                <label for="nif">NIF / CIF</label>
                                <input id="nif" name="nif" value="{{ old('nif') }}">
                            </div>
                        </div>
                    </div>
                    <div class="box">
                        <h2>Modes de livraison</h2>
                        @foreach ($summary['methods'] as $method)
                            <label class="choice">
                                <input type="radio" name="shipping" value="{{ $method['code'] }}" @checked(old('shipping', 'pickup') === $method['code'])>
                                <span><b>{{ format_eur($method['amount']) }}</b> — {{ $method['title'] }}<br><small>{{ $method['carrier'] }}</small></span>
                            </label>
                        @endforeach
                        @if ($summary['shippingNote'])
                            <p class="sku">{{ $summary['shippingNote'] }}</p>
                        @endif
                        <button class="btn light" type="submit" formnovalidate onclick="this.form.intent.value='quote'">Recalculer la livraison</button>
                    </div>
                    <div class="box">
                        <h2>Mode de paiement</h2>
                        <p class="sku">Mon adresse de facturation est la même que l'adresse de livraison.</p>
                        @foreach ([
                            'banktransfer' => 'Virement bancaire',
                            'cashondelivery' => 'Paiement à la livraison (contre-remboursement)',
                            'paypal' => 'PayPal',
                            'card' => 'Carte bancaire',
                            'bizum' => 'Bizum',
                        ] as $code => $label)
                            <label class="choice">
                                <input type="radio" name="payment" value="{{ $code }}" @checked(old('payment', 'banktransfer') === $code)>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div class="box">
                        <label for="comment">Commentaire</label>
                        <textarea id="comment" name="comment" rows="3">{{ old('comment') }}</textarea>
                        <label class="check"><input type="checkbox" name="newsletter" value="1" @checked(old('newsletter'))> M'inscrire à la lettre d'information</label>
                        <label class="check">
                            <input type="checkbox" name="terms" value="1" @checked(old('terms'))>
                            <span>En envoyant mes données, je confirme avoir lu et accepté les <a href="{{ route('page', 'conditions-generales') }}">conditions générales</a>.</span>
                        </label>
                        <label class="check">
                            <input type="checkbox" name="privacy" value="1" @checked(old('privacy'))>
                            <span>J'accepte que mes données soient utilisées pour exécuter la commande, comme décrit dans la <a href="{{ route('page', 'confidentialite') }}">politique de confidentialité</a>.</span>
                        </label>
                    </div>
                </div>
                <aside>
                    <div class="box">
                        <h2>Récapitulatif</h2>
                        @foreach ($summary['lines'] as $line)
                            <div class="summary-line"><span>{{ $line['name'] }} × {{ $line['qty'] }}</span><span>{{ format_eur($line['lineTtc']) }}</span></div>
                        @endforeach
                        <label for="coupon">Code promo</label>
                        <input id="coupon" name="coupon" value="{{ old('coupon', request('coupon')) }}" placeholder="BIENVENUE10">
                        @if ($couponError)
                            <p class="error">{{ $couponError }}</p>
                        @endif
                        @foreach ($errors->all() as $message)
                            <p class="error">{{ $message }}</p>
                        @endforeach
                        <div class="totals">
                            <div><span>Sous-total HT</span><span>{{ format_eur($summary['itemsHt']) }}</span></div>
                            @if ($summary['discountHt'] > 0)
                                <div><span>Remise</span><span>-{{ format_eur($summary['discountHt']) }}</span></div>
                            @endif
                            <div><span>Livraison</span><span>{{ format_eur($summary['shipping']['amount']) }}</span></div>
                            <div><span>TVA 21 %</span><span>{{ format_eur($summary['tax']) }}</span></div>
                            <div class="grand"><span>Total</span><span>{{ format_eur($summary['total']) }}</span></div>
                        </div>
                        <button class="btn block" type="submit" onclick="this.form.intent.value='place'">Valider et payer</button>
                        <p class="sku">
                            Responsable : Leñas Oliver SL — NIF B12757431 — C/ Pintor Cantalapiedra nº 1, 12192 Vilafamés (Castellón).
                            Les données servent à exécuter la commande et, si vous l'avez accepté, à vous envoyer des informations.
                        </p>
                    </div>
                </aside>
            </form>
        @endif
    </div>
@endsection
