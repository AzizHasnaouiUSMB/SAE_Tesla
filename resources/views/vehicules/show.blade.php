@extends('layouts.app')

@section('title', $modele->nommodele . ' | Tesla')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vehicules.css') }}">
@endpush

@section('content')
@php
    // Les photos de Model S et Model X sont sur fond blanc : on écrit le titre en noir
    $photoClaire = in_array($modele->nommodele, ['Model S', 'Model X']);
@endphp

{{-- Grand visuel : nom du modèle et bouton Commander --}}
<section class="fiche-hero {{ $photoClaire ? 'photo-claire' : '' }}">
    <img class="hero-photo" src="{{ asset(ltrim($modele->urlphoto, '/')) }}" alt="{{ $modele->nommodele }}">

    <div class="hero-texte">
        <h1 class="hero-titre">{{ $modele->nommodele }}</h1>
        <div class="hero-boutons">
            <a class="btn btn-bleu" href="{{ route('commande.configurer', $modele->idmodele) }}">Commander</a>
        </div>
    </div>
</section>

{{-- Présentation du modèle --}}
<section class="fiche-intro">
    <h2 class="section-titre">Découvrez le {{ $modele->nommodele }}</h2>
    <p class="section-intro">{{ $modele->descriptionmodele }}</p>
</section>

{{-- Caractéristiques principales : un onglet par version (motorisation) --}}
<section class="fiche-versions" id="versions">
    <h2 class="section-titre">Découvrir le {{ $modele->nommodele }}</h2>

    <div class="onglets">
        @foreach ($motorisations as $moto)
            <button class="onglet {{ $loop->first ? 'actif' : '' }}" data-version="{{ $moto->idmotorisation }}">
                {{ $moto->nommotorisation }}
            </button>
        @endforeach
    </div>

    @foreach ($motorisations as $moto)
        <ul class="version-stats {{ $loop->first ? '' : 'cache' }}" id="version-{{ $moto->idmotorisation }}">
            <li>
                <strong>{{ $moto->autonomiewltp }}<small>km</small></strong>
                <span>Autonomie (WLTP)</span>
            </li>
            <li>
                <strong>{{ number_format($moto->acceleration0a100, 1, ',', ' ') }}<small>s</small></strong>
                <span>0 à 100 km/h</span>
            </li>
            <li>
                <strong>{{ $moto->vitessemax }}<small>km/h</small></strong>
                <span>Vitesse max</span>
            </li>
        </ul>
    @endforeach
</section>

{{-- Bandeau final --}}
<section class="fiche-fin">
    <h2>{{ $modele->nommodele }}</h2>
    <p>À partir de {{ number_format($motorisations->min('prixbase'), 0, ',', ' ') }} €</p>
    <a class="btn btn-bleu" href="{{ route('commande.configurer', $modele->idmodele) }}">Commander</a>
</section>

<script src="{{ asset('js/vehicules-onglets.js') }}"></script>
@endsection
