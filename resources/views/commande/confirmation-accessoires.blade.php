@extends('layouts.app')

@section('title', 'Commande confirmée | Tesla')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vehicules.css') }}">
    <link rel="stylesheet" href="{{ asset('css/commande.css') }}">
@endpush

@section('content')
<div class="confirmation">
    <h1>Merci pour votre commande</h1>
    <p>Votre paiement de {{ number_format($commande->montanttotal, 2, ',', ' ') }} € a bien été effectué.</p>
    <p>Commande n° {{ $commande->idcommande }} du {{ $commande->datecommande->format('d/m/Y') }} - {{ $commande->statut->libellestatutcommande }}</p>
    @foreach ($commande->accessoires->lignes as $ligne)
        <p>{{ $ligne->qte }} × {{ $ligne->variante->accessoire->nomaccessoire }}{{ $ligne->variante->libelle() ? ' (' . $ligne->variante->libelle() . ')' : '' }}</p>
    @endforeach
    <p>Livraison : {{ $livraison->ligne1 }}, {{ $livraison->codepostal }} {{ $livraison->ville }}{{ $livraison->pays ? ', ' . $livraison->pays->nompays : '' }}</p>

    <a class="btn btn-bleu" href="{{ route('account.commandes') }}">Voir mes commandes</a>
</div>
@endsection