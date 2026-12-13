@extends('layouts.app')

@section('title', 'Commande confirmée | Tesla')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vehicules.css') }}">
    <link rel="stylesheet" href="{{ asset('css/commande.css') }}">
@endpush

@section('content')
@php
    $moto = $commande->voiture->vehicule->motorisation;
@endphp
<div class="confirmation">
    <h1>Merci pour votre commande</h1>
    <p>Votre acompte de {{ $acompte }} € a bien été payé : votre {{ $moto->modele->nommodele }} {{ $moto->nommotorisation }} est réservée.</p>
    <p>Commande n° {{ $commande->idcommande }} du {{ $commande->datecommande->format('d/m/Y') }} - {{ $commande->statut->libellestatutcommande }}</p>
    @if ($commande->voiture->periodelivraisonprevue)
        <p>Livraison prévue : {{ $commande->voiture->periodelivraisonprevue }}</p>
    @endif

    <a class="btn btn-bleu" href="{{ route('account.commandes') }}">Voir mes commandes</a>
</div>
@endsection
