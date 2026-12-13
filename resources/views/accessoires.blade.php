@extends('layouts.app')

@section('title', 'Accessoires | Tesla')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/panier.css') }}">
@endpush

@section('content')
<div class="panier panier-large">
    <h1>Accessoires</h1>

    {{-- Filtres : le bouton du filtre affiché est en bleu --}}
    <div class="accessoires-filtres">
        <a href="{{ url()->current() }}" class="panier-bouton {{ $filtreActif ? '' : 'panier-bouton-bleu' }}">
            Afficher tous les accessoires
        </a>
        <a href="{{ url()->current() }}?filtre=meilleures-ventes" class="panier-bouton {{ $filtreActif ? 'panier-bouton-bleu' : '' }}">
            Meilleures Ventes
        </a>
    </div>

    {{-- Recherche en direct : les accessoires dont le nom commence par le texte tapé (public/js/recherche-accessoires.js) --}}
    <input type="search" id="recherche-accessoires" class="recherche-accessoires" placeholder="Rechercher un accessoire" aria-label="Rechercher un accessoire" autocomplete="off">

    @if ($errors->any())
        <p class="panier-erreur">{{ $errors->first() }}</p>
    @endif

    <div class="accessoires">
        @foreach ($accessoires as $accessoire)
            <form class="accessoire" data-nom="{{ $accessoire->nomaccessoire }}" action="{{ route('panier.ajouter') }}" method="POST">
                @csrf
                <h2>{{ $accessoire->nomaccessoire }}</h2>
                <p>{{ $accessoire->descriptionaccessoire }}</p>

                {{-- Une variante épuisée est affichée mais ne peut pas être choisie --}}
                <select name="idvariante" aria-label="Choix pour {{ $accessoire->nomaccessoire }}" {{ $accessoire->variantes->where('quantitestock', '>', 0)->isEmpty() ? 'disabled' : '' }}>
                    {{-- Tout est épuisé : on affiche un texte plutôt qu'un menu vide --}}
                    @if ($accessoire->variantes->where('quantitestock', '>', 0)->isEmpty())
                        <option selected>Indisponible</option>
                    @endif
                    @foreach ($accessoire->variantes->sortBy('idvariante') as $variante)
                        <option value="{{ $variante->idvariante }}" {{ $variante->quantitestock > 0 ? '' : 'disabled' }}>
                            {{ $variante->libelle() ? $variante->libelle() . ' - ' : '' }}{{ number_format($variante->prixvariante, 2, ',', ' ') }} €{{ $variante->quantitestock > 0 ? '' : ' (épuisé)' }}
                        </option>
                    @endforeach
                </select>

                @if ($accessoire->variantes->where('quantitestock', '>', 0)->isNotEmpty())
                    <button type="submit" class="panier-bouton panier-bouton-bleu">Ajouter au panier</button>
                @else
                    <button type="button" class="panier-bouton" disabled>Épuisé</button>
                @endif
            </form>
        @endforeach
    </div>

    <p id="recherche-aucun" class="recherche-aucun" hidden>Aucun article ne correspond à votre recherche</p>
</div>

<script src="{{ asset('js/recherche-accessoires.js') }}"></script>
@endsection
