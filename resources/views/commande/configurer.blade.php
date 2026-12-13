@extends('layouts.app')

@section('title', 'Configurez votre ' . $modele->nommodele . ' | Tesla')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vehicules.css') }}">
    <link rel="stylesheet" href="{{ asset('css/commande.css') }}">
    {{-- Comme sur tesla.com, pas de pied de page dans le configurateur (la barre du bas le cacherait) --}}
    <style>footer { display: none; }</style>
@endpush

{{-- Comme sur tesla.com, le configurateur n'affiche que le logo dans l'en-tête --}}
@section('nav')
    <span></span>
@endsection

@php
    // Couleur affichée dans les pastilles (le nom vient de la base, la teinte est seulement visuelle)
    $teintes = [
        'Blanc Nacré Multicouches' => '#f2f2f2',
        'Noir Diamant' => '#0f0f10',
        'Gris Stealth' => '#4a4c51',
        'Argent Vif' => '#b5b7bb',
        'Rouge Ultra' => '#a3111b',
        'Intérieur Noir' => '#1b1b1b',
        'Intérieur Noir et Blanc' => 'linear-gradient(135deg, #1b1b1b 50%, #f2f2f2 50%)',
    ];

    // Photo de la galerie à montrer quand on change une option de ce type (fin du nom de fichier)
    $vues = [
        'Couleur extérieure' => 'exterieur',
        'Jantes' => 'jantes',
        'Couleur intérieure' => 'interieur',
        'Configuration des sièges' => 'sieges-arriere',
    ];

    // Texte du prix d'une option : « Inclus », « 1 300 € » ou « 9,99 €/mois »
    $prixTexte = function ($option) {
        if ($option->pivot->tarification === 'Inclus' || $option->pivot->prixoption == 0) {
            return 'Inclus';
        }
        $prix = number_format($option->pivot->prixoption, $option->pivot->prixoption == floor($option->pivot->prixoption) ? 0 : 2, ',', ' ') . ' €';
        return $option->pivot->tarification === 'Abonnement mensuel' ? $prix . '/mois' : $prix;
    };
@endphp

@section('content')
<form id="config" method="POST" action="{{ route('commande.demarrer') }}" class="config">
    @csrf
    <input type="hidden" name="idmotorisation" value="{{ $choisie->idmotorisation }}">

    {{-- À gauche : les photos de la motorisation choisie (une seule visible à la fois) --}}
    <div class="config-visuel">
        @forelse ($photos as $i => $p)
            <img src="{{ asset(ltrim($p->url, '/')) }}"
                 data-fichier="{{ basename($p->url) }}"
                 class="config-photo {{ $i === 0 ? 'actif' : '' }}"
                 alt="{{ $modele->nommodele }} {{ $choisie->nommotorisation }} : {{ $p->libellephoto }}">
        @empty
            <img src="{{ asset(ltrim($modele->urlphoto, '/')) }}" class="config-photo actif" alt="{{ $modele->nommodele }}">
        @endforelse

        @if ($photos->count() > 1)
            <div class="config-galerie">
                <button type="button" class="galerie-fleche" data-galerie="-1" aria-label="Photo précédente">&lsaquo;</button>
                <div class="galerie-points">
                    @foreach ($photos as $i => $p)
                        <button type="button" class="{{ $i === 0 ? 'actif' : '' }}" data-point="{{ $i }}" title="{{ $p->libellephoto }}"></button>
                    @endforeach
                </div>
                <button type="button" class="galerie-fleche" data-galerie="1" aria-label="Photo suivante">&rsaquo;</button>
            </div>
        @endif

        {{-- Bouton « Essais » en bas à gauche, comme sur Tesla (seulement pour les modèles qu'on peut essayer) --}}
        @if ($modele->essaipossible)
            <a class="config-essai" href="{{ route('essai', ['modele' => $modele->idmodele, 'motorisation' => $choisie->idmotorisation]) }}">Essais</a>
        @endif
    </div>

    {{-- À droite : motorisation puis options --}}
    <div class="config-panneau">
        <h1>{{ $modele->nommodele }}</h1>

        {{-- Mode de financement : selon le type de compte (Personnel / Business) et les financements
             proposés pour ce modèle. La valeur est « idtypecompte-idtypefinancement » (0 = comptant). --}}
        <label class="config-financement">
            <span>Mode de financement</span>
            <select name="financement">
                @foreach ($financements as $groupe)
                    @php $idCompte = $groupe['compte']->idtypecompte; @endphp
                    <optgroup label="{{ $groupe['compte']->libelletypecompte }}">
                        <option value="{{ $idCompte }}-0" @selected($financementChoisi == $idCompte . '-0')>Comptant</option>
                        @foreach ($groupe['financements'] as $financement)
                            @php $valeur = $idCompte . '-' . $financement->idtypefinancement; @endphp
                            <option value="{{ $valeur }}" @selected($financementChoisi == $valeur)>
                                {{ $financement->libellecomplet ?? $financement->libelletypefinancement }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </label>

        <div class="config-boite">
            {{-- Les 3 chiffres de la motorisation choisie --}}
            <ul class="config-stats">
                <li><strong>{{ $choisie->autonomiewltp }}<small>km</small></strong><span>Autonomie (WLTP)</span></li>
                <li><strong>{{ $choisie->vitessemax }}<small>km/h</small></strong><span>Vitesse maximale</span></li>
                <li><strong>{{ number_format($choisie->acceleration0a100, 1, ',', ' ') }}<small>s</small></strong><span>0 à 100 km/h</span></li>
            </ul>

            {{-- Une carte par motorisation : cliquer dessus recharge la page avec ce choix.
                 Comme sur Tesla, la gamme (Premium, Performance, Plaid) est écrite en italique après le modèle. --}}
            @foreach ($motorisations as $moto)
                @php
                    $mots = explode(' ', $moto->nommotorisation, 2);
                    $gamme = in_array($mots[0], ['Premium', 'Performance', 'Plaid']) ? $mots[0] : null;
                    $detail = $gamme ? ($mots[1] ?? '') : $moto->nommotorisation;
                @endphp
                <a href="?motorisation={{ $moto->idmotorisation }}"
                   class="version-carte {{ $moto->idmotorisation == $choisie->idmotorisation ? 'choisie' : '' }}">
                    <span>
                        <strong>{{ $modele->nommodele }} @if ($gamme)<em>{{ $gamme }}</em>@endif</strong>
                        @if ($detail)<small>{{ $detail }}</small>@endif
                    </span>
                    <span class="version-prix">{{ number_format($moto->prixbase, 0, ',', ' ') }} €</span>
                </a>
            @endforeach

            <p class="config-note">Recharge : +{{ $choisie->rechargesupercharge15mn }} km en 15 min au Superchargeur</p>
        </div>

        {{-- Une section par type d'option (peinture, jantes, intérieur...) --}}
        @foreach ($sections as $section)
            <section class="option-section">
                <h2>{{ $section['titre'] }}</h2>

                @if ($section['obligatoire'] && isset($teintes[$section['options']->first()->nomoption]))
                    {{-- Couleurs : des pastilles rondes, le nom et le prix de la couleur choisie en dessous --}}
                    <div class="pastilles">
                        @foreach ($section['options'] as $option)
                            <label class="pastille" title="{{ $option->nomoption }}">
                                <input type="radio" name="options[{{ $option->typeoption }}]" value="{{ $option->idoption }}"
                                       data-vue="{{ $vues[$option->typeoption] ?? '' }}"
                                       data-nom="{{ $option->nomoption }}" data-prix-texte="{{ $prixTexte($option) }}"
                                       data-prix="{{ $option->pivot->tarification === 'Prix fixe' ? $option->pivot->prixoption : 0 }}"
                                       data-description="{{ $option->descriptionoption }}"
                                       @if ($option->typeoption === 'Couleur extérieure') data-couleur="{{ $option->slug() }}" @endif
                                       @checked(in_array($option->idoption, $cochees))>
                                <span style="background: {{ $teintes[$option->nomoption] }}"></span>
                            </label>
                        @endforeach
                    </div>
                    <p class="pastille-choix"><strong data-affiche="nom"></strong> <span data-affiche="prix"></span></p>
                    <p class="option-description" data-affiche="description"></p>

                @elseif ($section['obligatoire'])
                    {{-- Jantes, sièges : une carte par choix, une seule cochée --}}
                    @foreach ($section['options'] as $option)
                        <label class="option-carte">
                            <input type="radio" name="options[{{ $option->typeoption }}]" value="{{ $option->idoption }}"
                                       data-vue="{{ $vues[$option->typeoption] ?? '' }}"
                                   data-nom="{{ $option->nomoption }}"
                                   data-prix="{{ $option->pivot->tarification === 'Prix fixe' ? $option->pivot->prixoption : 0 }}"
                                   @checked(in_array($option->idoption, $cochees))>
                            <span class="option-carte-contenu">
                                <span class="option-ligne">
                                    <strong>{{ $option->nomoption }}</strong>
                                    <span>{{ $prixTexte($option) }}</span>
                                </span>
                                <small>{{ $option->descriptionoption }}</small>
                            </span>
                        </label>
                    @endforeach

                @else
                    {{-- Options facultatives (attelage, conduite automatique...) : on peut les ajouter ou non --}}
                    @foreach ($section['options'] as $option)
                        <div class="option-facultative">
                            <div class="option-ligne">
                                <strong>{{ $option->nomoption }}</strong>
                                <span>{{ $prixTexte($option) }}</span>
                            </div>
                            <p class="option-description">{{ $option->descriptionoption }}</p>

                            {{-- Détail des fonctionnalités de l'option (table « detenir ») --}}
                            @if ($option->caracteristiques->isNotEmpty())
                                <button type="button" class="option-lien" data-ouvrir="details-{{ $option->idoption }}">Détails des fonctionnalités</button>
                                <dialog id="details-{{ $option->idoption }}" class="option-fenetre">
                                    <h3>{{ $option->nomoption }}</h3>
                                    <p>{{ $option->descriptionoption }}</p>
                                    <ul>
                                        @foreach ($option->caracteristiques as $caracteristique)
                                            <li>{{ $caracteristique->libellecaracteristique }}</li>
                                        @endforeach
                                    </ul>
                                    <p class="option-fenetre-prix">{{ $prixTexte($option) }}</p>
                                    <button type="button" class="btn btn-gris" data-fermer>Fermer</button>
                                </dialog>
                            @endif

                            <label class="option-ajouter">
                                <input type="checkbox" name="options[]" value="{{ $option->idoption }}"
                                       @if ($option->typeoption === \App\Http\Controllers\CommandeController::TYPE_EXCLUSIF) data-exclusif="{{ $option->typeoption }}" @endif
                                       data-nom="{{ $option->nomoption }}"
                                       data-prix="{{ $option->pivot->tarification === 'Prix fixe' ? $option->pivot->prixoption : 0 }}"
                                       data-mensuel="{{ $option->pivot->tarification === 'Abonnement mensuel' ? $option->pivot->prixoption : 0 }}"
                                       @checked(in_array($option->idoption, $cochees))>
                                <span class="ajouter">Ajouter</span>
                                <span class="retirer">Retirer</span>
                            </label>
                        </div>
                    @endforeach
                @endif
            </section>
        @endforeach
    </div>

    {{-- Barre du bas : résumé du choix + bouton Commander --}}
    <div class="config-barre">
        <div>
            <strong class="config-barre-nom">{{ $modele->nommodele }}</strong>
            <span id="resume">{{ $choisie->nommotorisation }}</span>
        </div>

        <div class="config-barre-droite">
            <div>
                <strong class="config-barre-prix" id="prix-total" data-base="{{ $choisie->prixbase }}">{{ number_format($choisie->prixbase, 0, ',', ' ') }} €</strong>
                <span id="prix-detail">Prix comptant • Livraison estimée : {{ $choisie->periodelivraisonprevue }}</span>
            </div>
            <button type="submit" class="btn btn-bleu">Commander</button>
        </div>
    </div>
</form>

<script>
    // Données utilisées par configurateur.js
    window.configurateur = {
        motorisation: @json($choisie->nommotorisation),
        livraison: @json($choisie->periodelivraisonprevue),
        dossierCouleurs: @json(asset('images/motorisations/couleurs')),
    };
</script>
<script src="{{ asset('js/configurateur.js') }}"></script>
@endsection
