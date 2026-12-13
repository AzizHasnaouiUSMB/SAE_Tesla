@extends('layouts.app')

@section('title', $accessoire->nomaccessoire . ' | Boutique Tesla')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/boutique.css') }}">
@endpush

@php
    // Couleur des pastilles (le nom vient de la base, la teinte est seulement visuelle)
    $teintes = ['Noir' => '#171a20', 'Blanc' => '#ffffff', 'Gris' => '#8e8e8e', 'Rouge Ultra' => '#a3111b', 'Blanc Nacré' => '#f2f2f2'];
    $prix = $variantesCouleur->min('prixvariante');
    $enStock = $variantesCouleur->where('quantitestock', '>', 0);
@endphp

@section('content')
<div class="boutique">
    @include('boutique._entete', ['dansProduit' => true])

    <div class="produit">
        {{-- À gauche : la photo en grand et les miniatures de la couleur choisie --}}
        <div class="produit-galerie">
            <div class="produit-photo">
                @if ($epuise)
                    <span class="boutique-epuise">Stock épuisé</span>
                @endif
                @if ($photos->isNotEmpty())
                    <img id="produit-photo" src="{{ asset(ltrim($photos->first()->url, '/')) }}" alt="{{ $accessoire->nomaccessoire }}">
                @endif
            </div>

            @if ($photos->count() > 1)
                <div class="produit-miniatures">
                    @foreach ($photos as $i => $photo)
                        <button type="button" class="{{ $i === 0 ? 'actif' : '' }}" data-photo="{{ asset(ltrim($photo->url, '/')) }}"
                                aria-label="Voir la photo {{ $i + 1 }}">
                            <img src="{{ asset(ltrim($photo->url, '/')) }}" alt="">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- À droite : nom, prix, couleur, ajout au panier, description et caractéristiques --}}
        <div class="produit-infos">
            <h1>{{ $accessoire->nomaccessoire }}</h1>
            <p class="produit-prix">{{ number_format($prix, $prix == floor($prix) ? 0 : 2, ',', ' ') }} €</p>

            @if ($couleurs->isNotEmpty())
                <div class="produit-couleurs">
                    <p>Couleur <strong>{{ $couleur->libellecouleur }}</strong></p>
                    <div class="boutique-pastilles">
                        @foreach ($couleurs as $c)
                            @php $cEpuisee = $variantes->where('idcouleur', $c->idcouleur)->sum('quantitestock') === 0; @endphp
                            <a href="{{ route('boutique.produit', [$accessoire->idaccessoire, 'couleur' => \Illuminate\Support\Str::slug($c->libellecouleur)]) }}"
                               class="boutique-pastille grande {{ $c->idcouleur === $couleur->idcouleur ? 'actif' : '' }} {{ $cEpuisee ? 'epuisee' : '' }}"
                               style="background: {{ $teintes[$c->libellecouleur] ?? '#cccccc' }}"
                               title="{{ $c->libellecouleur }}{{ $cEpuisee ? ' (épuisé)' : '' }}"
                               aria-label="{{ $c->libellecouleur }}{{ $cEpuisee ? ' (épuisé)' : '' }}"></a>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <p class="produit-erreur" role="alert">{{ $errors->first() }}</p>
            @endif

            @if ($epuise)
                {{-- Comme sur Tesla : l'article ne peut pas être ajouté au panier --}}
                <p class="produit-epuise">Cet article est épuisé dans cette couleur.</p>
                @if ($variantes->sum('quantitestock') > 0)
                    <p class="produit-aide">Il est encore disponible dans une autre couleur.</p>
                @endif
            @else
                <form method="POST" action="{{ route('panier.ajouter') }}" class="produit-panier">
                    @csrf
                    @if ($enStock->count() > 1)
                        {{-- Plusieurs tailles pour cette couleur --}}
                        <label>
                            <span>Taille</span>
                            <select name="idvariante">
                                @foreach ($variantesCouleur as $v)
                                    <option value="{{ $v->idvariante }}" @disabled($v->quantitestock <= 0)>
                                        {{ $v->taille?->libelletaille ?? 'Taille unique' }}{{ $v->quantitestock <= 0 ? ' (épuisé)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                    @else
                        <input type="hidden" name="idvariante" value="{{ $enStock->first()->idvariante }}">
                    @endif
                    {{-- Quantité : jusqu'à 10, sans dépasser le stock (le serveur revérifie selon la taille choisie) --}}
                    <label>
                        <span>Quantité</span>
                        <select name="quantite">
                            @for ($q = 1; $q <= min(10, $enStock->max('quantitestock')); $q++)
                                <option value="{{ $q }}" @selected(old('quantite', 1) == $q)>{{ $q }}</option>
                            @endfor
                        </select>
                    </label>
                    <button type="submit" class="produit-bouton">Ajouter au panier</button>
                </form>
            @endif

            <section class="produit-bloc">
                <h2>Description</h2>
                <p>{{ $accessoire->descriptionaccessoire }}</p>
            </section>

            @if ($caracteristiques->isNotEmpty())
                <section class="produit-bloc">
                    <h2>Caractéristiques</h2>
                    <ul>
                        @foreach ($caracteristiques as $caracteristique)
                            <li>{{ $caracteristique->libellecaracteristique }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>

    @if ($recommandes->isNotEmpty())
        <section class="boutique-section">
            <h2>Articles recommandés</h2>
            <ul class="boutique-grille boutique-grille-4">
                @foreach ($recommandes as $carte)
                    @include('boutique._carte')
                @endforeach
            </ul>
        </section>
    @endif
</div>

<script src="{{ asset('js/boutique.js') }}"></script>
@endsection
