@extends('layouts.app')

@section('title', 'Tesla | Voitures électriques')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vehicules.css') }}">
@endpush

@section('content')
{{-- Carrousel plein écran : une diapositive par modèle --}}
<section class="carrousel">
    <div class="carrousel-piste">
        @foreach ($modeles as $modele)
            <div class="carrousel-slide">
                <img class="hero-photo" src="{{ asset(ltrim($modele->urlphoto, '/')) }}" alt="{{ $modele->nommodele }}">

                <div class="hero-texte">
                    <h1 class="hero-titre">{{ $modele->nommodele }}</h1>
                    <p class="hero-soustitre">
                        À partir de {{ number_format($modele->motorisations->min('prixbase'), 0, ',', ' ') }} €
                        · Jusqu'à {{ $modele->motorisations->max('autonomiewltp') }} km d'autonomie (WLTP)
                    </p>
                    <div class="hero-boutons">
                        <a class="btn btn-bleu" href="{{ route('commande.configurer', $modele->idmodele) }}">Commander</a>
                        <a class="btn btn-blanc" href="{{ route('vehicules.show', $modele->idmodele) }}">Découvrir</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <button class="carrousel-fleche carrousel-fleche-gauche" id="precedent">&lsaquo;</button>
    <button class="carrousel-fleche carrousel-fleche-droite" id="suivant">&rsaquo;</button>

    <div class="carrousel-points">
        @foreach ($modeles as $modele)
            <button class="point"></button>
        @endforeach
    </div>
</section>

<script src="{{ asset('js/vehicules-carrousel.js') }}"></script>
@endsection
