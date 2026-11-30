@extends('layouts.app')

@section('title', 'Configurez votre ' . $modele->nommodele . ' | Tesla')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vehicules.css') }}">
    <link rel="stylesheet" href="{{ asset('css/commande.css') }}">
@endpush

{{-- Comme sur tesla.com, le configurateur n'affiche que le logo dans l'en-tête --}}
@section('nav')
    <span></span>
@endsection

@section('content')
<div class="config">
    {{-- À gauche : la photo de la motorisation choisie --}}
    <div class="config-visuel">
        <img src="{{ asset(ltrim($image, '/')) }}" alt="{{ $modele->nommodele }} {{ $choisie->nommotorisation }}">

        {{-- Flèches et points pour passer d'une photo à l'autre (extérieur, intérieur) --}}
        @if ($photos->count() > 1)
            @php $lien = '?motorisation=' . $choisie->idmotorisation . '&vue='; @endphp
            <div class="config-galerie">
                <a class="galerie-fleche" href="{{ $lien . (($vue - 1 + $photos->count()) % $photos->count()) }}">&lsaquo;</a>
                <div class="galerie-points">
                    @foreach ($photos as $i => $p)
                        <a href="{{ $lien . $i }}" class="{{ $i == $vue ? 'actif' : '' }}" title="{{ $p->libellephoto }}"></a>
                    @endforeach
                </div>
                <a class="galerie-fleche" href="{{ $lien . (($vue + 1) % $photos->count()) }}">&rsaquo;</a>
            </div>
        @endif
    </div>

    {{-- À droite : choix de la motorisation --}}
    <div class="config-panneau">
        <h1>{{ $modele->nommodele }}</h1>

        <div class="config-boite">
            {{-- Les 3 chiffres de la motorisation choisie --}}
            <ul class="config-stats">
                <li><strong>{{ $choisie->autonomiewltp }}<small>km</small></strong><span>Autonomie (WLTP)</span></li>
                <li><strong>{{ $choisie->vitessemax }}<small>km/h</small></strong><span>Vitesse maximale</span></li>
                <li><strong>{{ number_format($choisie->acceleration0a100, 1, ',', ' ') }}<small>s</small></strong><span>0 à 100 km/h</span></li>
            </ul>

            {{-- Recharge : km récupérés en 15 min sur un Superchargeur (motorisation choisie) --}}
            <ul class="config-stats">
                <li><strong>{{ $choisie->rechargesupercharge15mn }}<small>km</small></strong><span>Recharge en 15 min (Superchargeur)</span></li>
            </ul>

            {{-- Une carte par motorisation : cliquer dessus recharge la page avec ce choix --}}
            @foreach ($motorisations as $moto)
                <a href="?motorisation={{ $moto->idmotorisation }}"
                   class="version-carte {{ $moto->idmotorisation == $choisie->idmotorisation ? 'choisie' : '' }}">
                    <span>
                        <strong>{{ $modele->nommodele }}</strong>
                        <small>{{ $moto->nommotorisation }}</small>
                    </span>
                    <span class="version-prix">{{ number_format($moto->prixbase, 0, ',', ' ') }} €</span>
                </a>
            @endforeach
        </div>
    </div>
</div>

{{-- Barre du bas : résumé du choix + bouton Commander --}}
<div class="config-barre">
    <div>
        <strong class="config-barre-nom">{{ $modele->nommodele }}</strong>
        <span>{{ $choisie->nommotorisation }} • Livraison estimée : {{ $choisie->periodelivraisonprevue }}</span>
    </div>

    <div class="config-barre-droite">
        <div>
            <strong class="config-barre-prix">{{ number_format($choisie->prixbase, 0, ',', ' ') }} €</strong>
            <span>Prix comptant</span>
        </div>

        <form method="POST" action="{{ route('commande.demarrer') }}">
            @csrf
            <input type="hidden" name="idmotorisation" value="{{ $choisie->idmotorisation }}">
            <button type="submit" class="btn btn-bleu">Commander</button>
        </form>
    </div>
</div>
@endsection
