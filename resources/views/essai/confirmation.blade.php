@extends('layouts.app')

@section('title', 'Essai réservé | Tesla')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vehicules.css') }}">
    <link rel="stylesheet" href="{{ asset('css/essai.css') }}">
@endpush

@section('content')
@php $adresse = $essai->centre->adresse; @endphp
<div class="essai essai-confirmation">
    <div class="essai-entete">
        <h1>Votre essai est réservé</h1>
        <p>Un conseiller Tesla vous attendra au centre à l'heure choisie.</p>
    </div>

    <div class="essai-bloc">
        <div class="essai-colonne">
            <ul class="essai-resume">
                <li>
                    <span>Véhicule</span>
                    <strong>
                        {{ $essai->modele->nommodele }}
                        {{ $essai->motorisation ? $essai->motorisation->nommotorisation : '(aucune préférence de version)' }}
                    </strong>
                </li>
                <li>
                    <span>Date</span>
                    <strong>{{ $essai->dateheure->locale('fr')->isoFormat('dddd D MMMM YYYY [à] HH:mm') }}</strong>
                </li>
                <li>
                    <span>Lieu</span>
                    <strong>{{ $essai->centre->nomcentre }}</strong>
                    <small>{{ $adresse->ligne1 }}, {{ $adresse->codepostal }} {{ $adresse->ville }}</small>
                </li>
            </ul>

            <div class="essai-actions">
                <a class="btn btn-bleu" href="{{ route('commande.configurer', $essai->idmodele) }}">Configurer ce modèle</a>
                <a class="btn btn-gris" href="{{ route('accueil') }}">Retour à l'accueil</a>
            </div>
        </div>

        <div class="essai-visuel">
            <img src="{{ asset(ltrim($essai->motorisation ? $essai->motorisation->image() : $essai->modele->urlphoto, '/')) }}" alt="{{ $essai->modele->nommodele }}">
        </div>
    </div>
</div>
@endsection
