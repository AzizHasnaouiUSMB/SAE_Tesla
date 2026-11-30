@extends('layouts.app')

@section('title', 'Votre ' . $modele->nommodele . ' | Tesla')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vehicules.css') }}">
    <link rel="stylesheet" href="{{ asset('css/commande.css') }}">
@endpush

@section('content')
<div class="recap">
    <div class="config-visuel">
        <img src="{{ asset(ltrim($image, '/')) }}" alt="{{ $modele->nommodele }} {{ $motorisation->nommotorisation }}">
    </div>

    <div class="recap-panneau">
        <h1>Votre {{ $modele->nommodele }}</h1>
        <p class="recap-livraison">Livraison estimée : {{ $motorisation->periodelivraisonprevue }}</p>

        <h2>Récapitulatif</h2>
        <ul class="recap-lignes">
            <li>
                <span>{{ $modele->nommodele }} {{ $motorisation->nommotorisation }}</span>
                <span>{{ number_format($motorisation->prixbase, 0, ',', ' ') }} €</span>
            </li>
            <li class="recap-total">
                <span>Prix du véhicule</span>
                <span>{{ number_format($motorisation->prixbase, 0, ',', ' ') }} €</span>
            </li>
        </ul>

        {{-- Le sujet précise : acompte de 250 € à payer pour réserver, déduit du prix du véhicule --}}
        <p class="recap-acompte">Acompte de réservation : 250 € (déduit du prix du véhicule)</p>

        <a class="btn btn-gris" href="{{ route('commande.configurer', $modele->idmodele) }}?motorisation={{ $motorisation->idmotorisation }}">
            Modifier la motorisation
        </a>
        <a class="btn btn-gris" href="{{ route('panier') }}">Voir le panier</a>
    </div>
</div>
@endsection
