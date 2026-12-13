@extends('layouts.app')

@section('title', 'Votre ' . $modele->nommodele . ' | Tesla')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vehicules.css') }}">
    <link rel="stylesheet" href="{{ asset('css/commande.css') }}">
@endpush

@php
    // Prix d'une option : « Inclus », « 1 300 € » ou « 9,99 €/mois »
    $prixTexte = function ($option) {
        if ($option->pivot->tarification === 'Inclus' || $option->pivot->prixoption == 0) {
            return 'Inclus';
        }
        $prix = number_format($option->pivot->prixoption, $option->pivot->prixoption == floor($option->pivot->prixoption) ? 0 : 2, ',', ' ') . ' €';
        return $option->pivot->tarification === 'Abonnement mensuel' ? $prix . '/mois' : $prix;
    };

    // Lien « Modifier » : retour au configurateur avec la même motorisation et les mêmes options
    $lienModifier = route('commande.configurer', $modele->idmodele) . '?' . http_build_query([
        'motorisation' => $motorisation->idmotorisation,
        'options' => $options->pluck('idoption')->all(),
        'financement' => $financement['valeur'],
    ]);
@endphp

@section('content')
<div class="recap">
    <div class="config-visuel">
        <img src="{{ asset(ltrim($image, '/')) }}" alt="{{ $modele->nommodele }} {{ $motorisation->nommotorisation }}">
    </div>

    <div class="recap-panneau">
        <h1>Votre {{ $modele->nommodele }}</h1>
        <p class="recap-livraison">Livraison estimée : {{ $motorisation->periodelivraisonprevue }}</p>

        @if (session('message'))
            <p class="recap-message">{{ session('message') }}</p>
        @endif

        <h2>Récapitulatif</h2>
        <ul class="recap-lignes">
            <li>
                <span>{{ $modele->nommodele }} {{ $motorisation->nommotorisation }}</span>
                <span>{{ number_format($motorisation->prixbase, 0, ',', ' ') }} €</span>
            </li>

            {{-- Une ligne par option choisie --}}
            @foreach ($options as $option)
                <li>
                    <span>
                        {{ $option->nomoption }}
                        <small>{{ $option->typeoption }}</small>
                    </span>
                    <span>{{ $prixTexte($option) }}</span>
                </li>
            @endforeach

            <li class="recap-total">
                <span>Prix du véhicule</span>
                <span>{{ number_format($prixTotal, 0, ',', ' ') }} €</span>
            </li>

            {{-- Les abonnements ne sont pas dans le prix du véhicule : ils sont payés chaque mois --}}
            @if ($abonnements->isNotEmpty())
                <li class="recap-mensuel">
                    <span>Abonnements</span>
                    <span>{{ number_format($abonnements->sum(fn ($o) => (float) $o->pivot->prixoption), 2, ',', ' ') }} €/mois</span>
                </li>
            @endif
        </ul>

        {{-- Mode de financement choisi dans le configurateur --}}
        <p class="recap-financement">
            <span>Mode de financement</span>
            <strong>{{ $financement['compte']->libelletypecompte }} : {{ $financement['libelle'] }}</strong>
        </p>

        {{-- Le sujet précise : acompte de 250 € à payer pour réserver, déduit du prix du véhicule --}}
        <p class="recap-acompte">Acompte de réservation : 250 € (déduit du prix du véhicule)</p>

        <a class="btn btn-gris" href="{{ $lienModifier }}">Modifier la configuration</a>
        <a class="btn btn-gris" href="{{ route('panier') }}">Voir le panier</a>
        <a class="btn btn-gris" href="{{ route('commande.pdf') }}">Télécharger le PDF</a>

        {{-- Visiteur : il crée son compte ici, avec ses adresses et sa carte, avant de commander --}}
        @guest
            @include('commande._compte')
        @endguest

        {{-- Client connecté : il paie l'acompte pour réserver son véhicule --}}
        @auth
            @include('commande._acompte')
        @endauth
    </div>
</div>
@endsection
