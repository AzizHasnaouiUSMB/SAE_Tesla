@extends('layouts.app')

@section('title', 'Mes commandes | Tesla')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/compte.css') }}">
    <link rel="stylesheet" href="{{ asset('css/panier.css') }}">
@endpush

@section('content')
<div class="compte">
    <div class="compte-entete">
        <h1>Mes commandes</h1>
        <a class="compte-bouton" href="{{ route('account') }}">Retour au compte</a>
    </div>

    @forelse ($commandes as $commande)
        <section class="compte-carte">
            <h2>Commande n° {{ $commande->idcommande }}</h2>
            <p>{{ $commande->datecommande->format('d/m/Y') }} - {{ $commande->statut->libellestatutcommande }}</p>

            @if ($commande->voiture)
                @php
                    $moto = $commande->voiture->vehicule->motorisation;
                @endphp
                <div class="panier-ligne">
                    <div class="panier-infos">
                        <strong>{{ $moto->modele->nommodele }} {{ $moto->nommotorisation }}</strong>
                        @if ($commande->voiture->periodelivraisonprevue)
                            <span>Livraison prévue : {{ $commande->voiture->periodelivraisonprevue }}</span>
                        @endif
                    </div>
                    <span class="panier-prix">{{ number_format($commande->voiture->prixvehicule, 2, ',', ' ') }} €</span>
                </div>
            @endif

            @foreach ($commande->accessoires?->lignes ?? [] as $ligne)
                <div class="panier-ligne">
                    <div class="panier-infos">
                        <strong>{{ $ligne->variante->accessoire->nomaccessoire }}</strong>
                        @if ($ligne->variante->libelle())
                            <span>{{ $ligne->variante->libelle() }}</span>
                        @endif
                        <span>{{ $ligne->qte }} x {{ number_format($ligne->prixunitaire, 2, ',', ' ') }} €</span>
                        @if ($ligne->dateannulation)
                            <span>Article annulé</span>
                        @endif
                    </div>
                    <span class="panier-prix">{{ number_format($ligne->qte * $ligne->prixunitaire, 2, ',', ' ') }} €</span>
                </div>
            @endforeach

            <p class="panier-total"><span>Total de la commande</span><span>{{ number_format($commande->montanttotal, 2, ',', ' ') }} €</span></p>
        </section>
    @empty
        <p>Vous n'avez encore passé aucune commande.</p>
    @endforelse
</div>
@endsection
