@extends('layouts.app')

@section('title', 'Commander les accessoires | Tesla')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vehicules.css') }}">
    <link rel="stylesheet" href="{{ asset('css/commande.css') }}">
    <link rel="stylesheet" href="{{ asset('css/panier.css') }}">
@endpush

@section('content')
@php
    // Carte cochée au départ : celle déjà choisie, sinon la plus récente, sinon une nouvelle
    $carteChoisie = old('carte', $paiement['cartes']->first()->idcarte ?? 'nouvelle');
@endphp
<div class="panier">
    <h1>Commander les accessoires</h1>

    @if ($errors->any())
        <p class="panier-erreur">La commande n'a pas été passée : {{ $errors->first() }}</p>
    @endif

    <section>
        <h2>Articles</h2>
        @foreach ($variantes as $variante)
            <div class="panier-ligne">
                <div class="panier-infos">
                    <strong>{{ $variante->accessoire->nomaccessoire }}</strong>
                    @if ($variante->libelle())
                        <span>{{ $variante->libelle() }}</span>
                    @endif
                    <span>Quantité : {{ $quantites[$variante->idvariante] }}</span>
                </div>
                <span class="panier-prix">{{ number_format($variante->prixvariante * $quantites[$variante->idvariante], 2, ',', ' ') }} €</span>
            </div>
        @endforeach
        <p class="panier-total"><span>Total</span><span>{{ number_format($total, 2, ',', ' ') }} €</span></p>
    </section>

    <form id="commande-accessoires" method="POST" action="{{ route('panier.commander') }}" class="commande-form">
        @csrf

        <h2>Adresse de facturation</h2>
        @if ($paiement['adresses']->isEmpty())
            <p class="commande-aide">Aucune adresse enregistrée. <a href="{{ route('account.adresse.ajouter') }}">Ajouter une adresse</a></p>
        @else
            <div class="commande-champ">
                <label for="idadresse">Adresse</label>
                <select id="idadresse" name="idadresse" required>
                    @foreach ($paiement['adresses'] as $adresse)
                        <option value="{{ $adresse->idadresse }}" @selected(old('idadresse') == $adresse->idadresse)>
                            {{ $adresse->ligne1 }}, {{ $adresse->codepostal }} {{ $adresse->ville }}{{ $adresse->pays ? ', ' . $adresse->pays->nompays : '' }}
                        </option>
                    @endforeach
                </select>
                @error('idadresse') <span class="commande-erreur">{{ $message }}</span> @enderror
            </div>
        @endif

        <h2>Carte bancaire</h2>
        <div class="commande-types">
            @foreach ($paiement['cartes'] as $carte)
                <label>
                    <input type="radio" name="carte" value="{{ $carte->idcarte }}" @checked($carteChoisie == $carte->idcarte)>
                    Carte •••• {{ $carte->numerocb }} ({{ sprintf('%02d', $carte->moisexpiration) }}/{{ $carte->anneeexpiration }}) - {{ $carte->nomtitulaire }}
                </label>
            @endforeach
            <label><input type="radio" name="carte" value="nouvelle" id="carte-nouvelle" @checked($carteChoisie === 'nouvelle')> Nouvelle carte</label>
        </div>
        @error('carte') <span class="commande-erreur">{{ $message }}</span> @enderror

        {{-- Le numéro et le CVV ne sont jamais réaffichés ni enregistrés (seuls les 4 derniers chiffres sont gardés) --}}
        <div data-si="carte-nouvelle">
            <div class="commande-champ">
                <label for="carte_titulaire">Nom figurant sur la carte</label>
                <input type="text" id="carte_titulaire" name="carte_titulaire" value="{{ old('carte_titulaire') }}" maxlength="100" autocomplete="cc-name" data-requis>
                @error('carte_titulaire') <span class="commande-erreur">{{ $message }}</span> @enderror
            </div>
            <div class="commande-champ">
                <label for="carte_numero">Numéro de la carte</label>
                <input type="text" id="carte_numero" name="carte_numero" inputmode="numeric" maxlength="23" autocomplete="cc-number" data-requis>
                @error('carte_numero') <span class="commande-erreur">{{ $message }}</span> @enderror
            </div>
            <div class="commande-champ">
                <label for="carte_mois">Mois d'expiration</label>
                <select id="carte_mois" name="carte_mois" autocomplete="cc-exp-month" data-requis>
                    <option value="">Mois</option>
                    @foreach (range(1, 12) as $mois)
                        <option value="{{ $mois }}" @selected(old('carte_mois') == $mois)>{{ sprintf('%02d', $mois) }}</option>
                    @endforeach
                </select>
                @error('carte_mois') <span class="commande-erreur">{{ $message }}</span> @enderror
            </div>
            <div class="commande-champ">
                <label for="carte_annee">Année d'expiration</label>
                <select id="carte_annee" name="carte_annee" autocomplete="cc-exp-year" data-requis>
                    <option value="">Année</option>
                    @foreach (range(date('Y'), date('Y') + 15) as $annee)
                        <option value="{{ $annee }}" @selected(old('carte_annee') == $annee)>{{ $annee }}</option>
                    @endforeach
                </select>
                @error('carte_annee') <span class="commande-erreur">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="commande-champ">
            <label for="carte_cvv">Code CVV</label>
            <input type="password" id="carte_cvv" name="carte_cvv" inputmode="numeric" maxlength="4" autocomplete="cc-csc" required>
            @error('carte_cvv') <span class="commande-erreur">{{ $message }}</span> @enderror
        </div>

        <button type="submit" class="btn btn-bleu" @disabled($paiement['adresses']->isEmpty())>Payer {{ number_format($total, 2, ',', ' ') }} €</button>
    </form>
</div>

<script src="{{ asset('js/commande-accessoires.js') }}"></script>
@endsection