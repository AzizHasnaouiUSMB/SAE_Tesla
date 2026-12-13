@extends('layouts.app')

@section('title', ($categorie ? $categorie->libellecategorie . ' | ' : '') . 'Boutique Tesla')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/boutique.css') }}">
@endpush

@php
    // Couleur des pastilles (le nom vient de la base, la teinte est seulement visuelle)
    $teintes = ['Noir' => '#171a20', 'Blanc' => '#ffffff', 'Gris' => '#8e8e8e', 'Rouge Ultra' => '#a3111b', 'Blanc Nacré' => '#f2f2f2'];
@endphp

@section('content')
<div class="boutique">
    @include('boutique._entete')

    @if (!$categorie)
        {{-- Accueil de la boutique : les grandes catégories --}}
        <h1>Boutique</h1>
        <ul class="boutique-categories">
            @foreach ($principales as $p)
                <li><a href="{{ $urls[$p->idcategorie] }}">{{ $p->libellecategorie }}</a></li>
            @endforeach
        </ul>
    @else
        <h1>{{ $categorie->libellecategorie }}</h1>

        @if ($sections)
            {{-- Une section par sous-catégorie, comme la page « Homme » de Tesla --}}
            @foreach ($sections as $section)
                <section class="boutique-section">
                    <h2><a href="{{ $urls[$section['categorie']->idcategorie] }}">{{ $section['categorie']->libellecategorie }}</a></h2>
                    <ul class="boutique-grille">
                        @foreach ($section['cartes'] as $carte)
                            @include('boutique._carte')
                        @endforeach
                    </ul>
                </section>
            @endforeach
        @elseif ($cartes->isNotEmpty())
            <ul class="boutique-grille">
                @foreach ($cartes as $carte)
                    @include('boutique._carte')
                @endforeach
            </ul>
        @else
            <p class="boutique-vide">Aucun article dans cette catégorie pour le moment.</p>
        @endif
    @endif
</div>
@endsection
