@extends('layouts.app')

{{-- Même formulaire pour ajouter (adresse vide) et pour modifier --}}
@php
    $titre = $adresse->exists ? 'Modifier mon adresse' : 'Ajouter une adresse';
@endphp

@section('title', $titre . ' | Tesla')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/compte.css') }}">
@endpush

@section('content')
<div class="compte">
    <div class="compte-entete">
        <h1>{{ $titre }}</h1>
    </div>

    <form action="{{ $adresse->exists ? route('account.adresse.enregistrer', $adresse->idadresse) : route('account.adresse.creer') }}"
          method="POST" class="compte-carte compte-formulaire">
        @csrf
        @if ($adresse->exists)
            @method('PUT')
        @endif

        @foreach ([
            ['ligne1', 'Adresse', 100, true],
            ['ligne2', 'Complément (facultatif)', 100, false],
            ['codepostal', 'Code postal', 5, true],
            ['ville', 'Ville', 30, true],
            ['departement', 'Département ou région', 100, true],
        ] as [$nom, $libelle, $max, $obligatoire])
            <div>
                <label for="{{ $nom }}">{{ $libelle }}</label>
                <input type="text" id="{{ $nom }}" name="{{ $nom }}" value="{{ old($nom, $adresse->$nom) }}" maxlength="{{ $max }}" {{ $obligatoire ? 'required' : '' }}>
                @error($nom)
                    <span class="compte-erreur">{{ $message }}</span>
                @enderror
            </div>
        @endforeach

        <div>
            <label for="idpays">Pays</label>
            <select id="idpays" name="idpays" required>
                @foreach ($pays as $p)
                    <option value="{{ $p->idpays }}" {{ old('idpays', $adresse->idpays) == $p->idpays ? 'selected' : '' }}>{{ $p->nompays }}</option>
                @endforeach
            </select>
            @error('idpays')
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
