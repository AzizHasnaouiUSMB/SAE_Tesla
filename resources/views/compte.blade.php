@extends('layouts.app')

@section('title', 'Mon compte | Tesla')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/compte.css') }}">
@endpush

@section('content')
<div class="compte">
    <div class="compte-entete">
        <h1>Bonjour {{ $client->prospect->prenomprospect }}</h1>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="compte-bouton">Se déconnecter</button>
        </form>
    </div>

    @if (session('message'))
        <p class="compte-message">{{ session('message') }}</p>
    @endif

    <section class="compte-carte">
        <h2>Profil</h2>
        <dl>
            <div><dt>Prénom</dt><dd>{{ $client->prospect->prenomprospect }}</dd></div>
            <div><dt>Nom</dt><dd>{{ $client->prospect->nomprospect }}</dd></div>
            <div><dt>E-mail</dt><dd>{{ $client->prospect->email }}</dd></div>
            <div><dt>Téléphone</dt><dd>{{ $client->prospect->numtel ?: 'Non renseigné' }}</dd></div>
            <div><dt>Type de compte</dt><dd>{{ $client->typeCompte->libelletypecompte }}</dd></div>
        </dl>
        <a class="compte-lien" href="{{ route('account.profil') }}">Modifier le profil</a>
    </section>

    <section class="compte-carte">
        <h2>Commandes</h2>
        <p>Retrouvez les véhicules et accessoires que vous avez commandés.</p>
        <a class="compte-lien" href="{{ route('account.commandes') }}">Voir mes commandes</a>
    </section>

    {{-- Seulement pour un compte business --}}
    @if ($client->business)
        <section class="compte-carte">
            <h2>Entreprise</h2>
            <dl>
                <div><dt>Nom</dt><dd>{{ $client->business->nomentreprise }}</dd></div>
                <div><dt>Numéro de TVA</dt><dd>{{ $client->business->numerotva }}</dd></div>
            </dl>
        </section>
    @endif

    <section class="compte-carte">
        <h2>Adresses</h2>
        @forelse ($client->adresses as $adresse)
            <address>
                <strong>{{ $adresse->typeAdresse->libelletypeadresse }}</strong>
                <span>{{ $adresse->ligne1 }}</span>
                @if ($adresse->ligne2)
                    <span>{{ $adresse->ligne2 }}</span>
                @endif
                <span>{{ $adresse->codepostal }} {{ $adresse->ville }}</span>
                <span>{{ $adresse->departement }}, {{ $adresse->pays->nompays }}</span>
                <a class="compte-lien" href="{{ route('account.adresse.modifier', $adresse->idadresse) }}">Modifier cette adresse</a>
            </address>
        @empty
            <p>Aucune adresse enregistrée.</p>
        @endforelse
        <a class="compte-lien" href="{{ route('account.adresse.ajouter') }}">Ajouter une adresse</a>
    </section>

    <section class="compte-carte">
        <h2>Sécurité</h2>
        <dl>
            <div><dt>Mot de passe</dt><dd>••••••••</dd></div>
            <div><dt>Double authentification</dt><dd>{{ $client->auth2fa ? 'Activée' : 'Désactivée' }}</dd></div>
        </dl>
    </section>
</div>
@endsection
