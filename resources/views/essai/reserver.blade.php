@extends('layouts.app')

@section('title', 'Réserver un essai | Tesla')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vehicules.css') }}">
    <link rel="stylesheet" href="{{ asset('css/essai.css') }}">
@endpush

@php
    // Valeurs déjà saisies (après une erreur), sinon valeurs par défaut
    $modeleCoche = (int) old('idmodele', $modeleChoisi);
    $motorisationCochee = old('idmotorisation', $motorisationChoisie);
    $centreCoche = (int) old('idcentre', $centres->first()?->idcentre);
@endphp

@section('content')
<form method="POST" action="{{ route('essai.reserver') }}" class="essai" id="essai">
    @csrf

    <div class="essai-entete">
        <h1>Réserver un essai</h1>
        <p>Découvrez la technologie Tesla et obtenez les réponses à toutes vos questions</p>
    </div>

    @if ($errors->any())
        <div class="essai-erreurs" role="alert">
            <p>Vérifiez les informations suivantes :</p>
            <ul>
                @foreach ($errors->all() as $erreur)
                    <li>{{ $erreur }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 1. Le modèle (et éventuellement la version) --}}
    <section class="essai-bloc">
        <div class="essai-colonne">
            <h2>Sélectionner un modèle</h2>

            @foreach ($modeles as $modele)
                <div class="essai-modele">
                    <label class="essai-carte">
                        <input type="radio" name="idmodele" value="{{ $modele->idmodele }}"
                               data-nom="{{ $modele->nommodele }}" data-image="{{ asset(ltrim($modele->urlphoto, '/')) }}"
                               @checked($modele->idmodele === $modeleCoche)>
                        <span>
                            <strong>{{ $modele->nommodele }}</strong>
                            <small>{{ $modele->descriptionmodele }}</small>
                        </span>
                    </label>

                    {{-- Versions du modèle : visibles seulement quand le modèle est coché --}}
                    <div class="essai-versions">
                        <p>Préférence de version</p>
                        <div class="essai-pilules">
                            <label class="essai-pilule">
                                <input type="radio" name="idmotorisation" value=""
                                       @checked($modele->idmodele === $modeleCoche && !$motorisationCochee)>
                                <span>Aucune préférence</span>
                            </label>
                            @foreach ($modele->motorisations as $moto)
                                <label class="essai-pilule">
                                    <input type="radio" name="idmotorisation" value="{{ $moto->idmotorisation }}"
                                           @checked($motorisationCochee == $moto->idmotorisation)>
                                    <span>{{ $moto->nommotorisation }}</span>
                                </label>
                            @endforeach
                        </div>
                        <small>La disponibilité varie selon la région et ne peut pas toujours être garantie</small>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="essai-visuel">
            @php $premier = $modeles->firstWhere('idmodele', $modeleCoche) ?? $modeles->first(); @endphp
            @if ($premier)
                <img id="essai-image" src="{{ asset(ltrim($premier->urlphoto, '/')) }}" alt="{{ $premier->nommodele }}">
            @endif
        </div>
    </section>

    {{-- 2. Le lieu et l'heure --}}
    <section class="essai-bloc">
        <div class="essai-colonne">
            <h2>Sélectionner un lieu et une heure</h2>
            <p class="essai-aide">Choisissez le centre Tesla où vous souhaitez faire votre essai, puis une date et un horaire.</p>

            <div class="essai-centres">
                @foreach ($centres as $centre)
                    @php $adresse = $centre->adresse; @endphp
                    <label class="essai-carte">
                        <input type="radio" name="idcentre" value="{{ $centre->idcentre }}"
                               data-nom="{{ $centre->nomcentre }}"
                               data-adresse="{{ $adresse->ligne1 }}, {{ $adresse->codepostal }} {{ $adresse->ville }}"
                               @checked($centre->idcentre === $centreCoche)>
                        <span>
                            <strong>{{ $centre->nomcentre }}</strong>
                            <small>{{ $adresse->ligne1 }}, {{ $adresse->codepostal }} {{ $adresse->ville }}</small>
                        </span>
                    </label>
                @endforeach
            </div>

            <div class="essai-champs">
                <label>
                    <span>Date</span>
                    <input type="date" name="date" id="essai-date" min="{{ $dateMin }}" max="{{ $dateMax }}"
                           value="{{ old('date', $dateMin) }}" required>
                </label>
                <label>
                    <span>Horaire</span>
                    <select name="heure" id="essai-heure" required>
                        @foreach ($creneaux as $creneau)
                            <option value="{{ $creneau }}" @selected(old('heure', '10:00') === $creneau)>{{ $creneau }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
        </div>

        {{-- Carte du centre choisi (Google Maps) --}}
        <div class="essai-visuel">
            @php $centre = $centres->firstWhere('idcentre', $centreCoche); @endphp
            @if ($centre)
                <iframe id="essai-carte" title="Plan d'accès au centre Tesla" loading="lazy"
                        src="https://maps.google.com/maps?q={{ urlencode($centre->adresse->ligne1 . ', ' . $centre->adresse->codepostal . ' ' . $centre->adresse->ville) }}&output=embed"></iframe>
            @endif
        </div>
    </section>

    {{-- 3. Le conducteur --}}
    <section class="essai-bloc">
        <div class="essai-colonne">
            <h2>Informations du conducteur</h2>

            <div class="essai-champs">
                <label>
                    <span>Prénom</span>
                    <input type="text" name="prenom" maxlength="50" autocomplete="given-name" required
                           value="{{ old('prenom', $prospect?->prenomprospect) }}">
                </label>
                <label>
                    <span>Nom</span>
                    <input type="text" name="nom" maxlength="50" autocomplete="family-name" required
                           value="{{ old('nom', $prospect?->nomprospect) }}">
                </label>
                <label>
                    <span>Adresse e-mail</span>
                    <input type="email" name="email" maxlength="100" autocomplete="email" required
                           value="{{ old('email', $prospect?->email) }}">
                </label>
                <label>
                    <span>Numéro de téléphone</span>
                    <input type="tel" name="telephone" maxlength="20" autocomplete="tel" placeholder="06 12 34 56 78"
                           value="{{ old('telephone', $prospect?->numtel) }}">
                </label>
            </div>

            <p class="essai-aide">En cliquant sur « Planifier », j'accepte que Tesla me contacte au sujet de cet essai.</p>
        </div>

        <div class="essai-visuel essai-visuel-voiture">
            <img src="{{ asset('images/modeles/menu/' . pathinfo($premier?->urlphoto ?? '', PATHINFO_FILENAME) . '.png') }}" alt="" id="essai-image-detouree">
        </div>
    </section>

    {{-- Barre du bas : résumé + bouton Planifier --}}
    <div class="essai-barre">
        <div>
            <strong id="barre-modele">{{ $premier?->nommodele }}</strong>
            <span id="barre-detail"></span>
        </div>
        <button type="submit" class="btn btn-bleu">Planifier</button>
    </div>
</form>

<script src="{{ asset('js/essai.js') }}"></script>
@endsection
