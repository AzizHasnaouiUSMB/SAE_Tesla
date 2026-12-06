@extends('layouts.app')

@section('title', 'Modifier mon profil | Tesla')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/compte.css') }}">
@endpush

@section('content')
<div class="compte">
    <div class="compte-entete">
        <h1>Modifier mon profil</h1>
    </div>

    <form action="{{ route('account.profil.enregistrer') }}" method="POST" class="compte-carte compte-formulaire">
        @csrf
        @method('PUT')

        {{-- Le prénom et le nom ne sont pas modifiables --}}
        <dl class="compte-formulaire-fixe">
            <div><dt>Prénom</dt><dd>{{ $prospect->prenomprospect }}</dd></div>
            <div><dt>Nom</dt><dd>{{ $prospect->nomprospect }}</dd></div>
        </dl>

        @foreach ([
            ['email', 'E-mail', 'email', $prospect->email, 100, true],
            ['telephone', 'Téléphone (facultatif)', 'tel', $prospect->numtel, 20, false],
        ] as [$nom, $libelle, $type, $valeur, $max, $obligatoire])
            <div>
                <label for="{{ $nom }}">{{ $libelle }}</label>
                <input type="{{ $type }}" id="{{ $nom }}" name="{{ $nom }}" value="{{ old($nom, $valeur) }}" maxlength="{{ $max }}" {{ $obligatoire ? 'required' : '' }}>
                @error($nom)
                    <span class="compte-erreur">{{ $message }}</span>
                @enderror
            </div>
        @endforeach

        <div>
            <label for="current_password">Mot de passe actuel (seulement si vous changez d'e-mail)</label>
            <input type="password" id="current_password" name="current_password" autocomplete="current-password">
            @error('current_password')
                <span class="compte-erreur">{{ $message }}</span>
            @enderror
        </div>

        <div class="compte-actions">
            <button type="submit" class="compte-bouton compte-bouton-bleu">Enregistrer</button>
            <a href="{{ route('account') }}" class="compte-bouton">Annuler</a>
        </div>
    </form>
</div>
@endsection
