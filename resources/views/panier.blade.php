 @extends('layouts.app')

@section('title', 'Panier | Tesla')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/panier.css') }}">
@endpush

@section('content')
<div class="panier">
    <h1>Panier</h1>

    @if (session('message'))
        <p class="panier-message">{{ session('message') }}</p>
    @endif
    @if ($errors->any())
        <p class="panier-erreur">{{ $errors->first() }}</p>
    @endif
    @if ($stockModifie)
        <p class="panier-erreur">Le stock a changé : certaines quantités ont été ajustées.</p>
    @endif

    @if (!$motorisation && $variantes->isEmpty())
        <p>Votre panier est vide.</p>
        <p class="panier-liens">
            <a href="{{ route('accueil') }}">Découvrir les véhicules</a>
            <a href="{{ route('accessoires') }}">Voir les accessoires</a>
        </p>
    @endif

    @if ($motorisation)
        <section>
            <h2>Véhicule</h2>
            <div class="panier-ligne">
                <img src="{{ asset(ltrim($image, '/')) }}" alt="{{ $motorisation->modele->nommodele }}">
                <div class="panier-infos">
                    <strong>{{ $motorisation->modele->nommodele }} {{ $motorisation->nommotorisation }}</strong>
                    <span>Livraison estimée : {{ $motorisation->periodelivraisonprevue }}</span>
                    <a href="{{ route('commande.recapitulatif') }}">Voir la commande</a>
                </div>
                {{-- Prix avec les options choisies dans le configurateur --}}
                <span class="panier-prix">{{ number_format(session('commande.prixtotal', $motorisation->prixbase), 2, ',', ' ') }} €</span>
                <form action="{{ route('panier.vehicule.retirer') }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="panier-bouton">Retirer</button>
                </form>
            </div>
        </section>
    @endif

    @if ($variantes->isNotEmpty())
        <section>
            <h2>Accessoires</h2>
            @foreach ($variantes as $variante)
                @php
                    // Fiche de l'article, ouverte sur la couleur mise dans le panier
                    $fiche = route('boutique.produit', $variante->idaccessoire)
                        . ($variante->couleur ? '?couleur=' . \Illuminate\Support\Str::slug($variante->couleur->libellecouleur) : '');
                @endphp
                <div class="panier-ligne">
                    <a href="{{ $fiche }}" class="panier-photo-accessoire">
                        @if ($images[$variante->idvariante])
                            <img src="{{ asset(ltrim($images[$variante->idvariante], '/')) }}" alt="{{ $variante->accessoire->nomaccessoire }}">
                        @endif
                    </a>
                    <div class="panier-infos">
                        <a href="{{ $fiche }}" class="panier-nom"><strong>{{ $variante->accessoire->nomaccessoire }}</strong></a>
                        @if ($variante->libelle())
                            <span>{{ $variante->libelle() }}</span>
                        @endif
                        <span>{{ number_format($variante->prixvariante, 2, ',', ' ') }} € l'unité</span>
                    </div>
                    <form action="{{ route('panier.modifier', $variante->idvariante) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="number" name="quantite" aria-label="Quantité" min="1" max="{{ $variante->quantitestock }}" value="{{ $quantites[$variante->idvariante] }}" required>
                        <button type="submit" class="panier-bouton">Modifier</button>
                    </form>
                    <span class="panier-prix">{{ number_format($variante->prixvariante * $quantites[$variante->idvariante], 2, ',', ' ') }} €</span>
                    <form action="{{ route('panier.retirer', $variante->idvariante) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="panier-bouton">Retirer</button>
                    </form>
                </div>
            @endforeach
            <p class="panier-soustotal">Sous-total accessoires : {{ number_format($totalAccessoires, 2, ',', ' ') }} €</p>
            
            <form action="{{ route('panier.commande') }}" method="GET">
                <button type="submit" class="panier-bouton panier-bouton-bleu">Commander les articles</button>
            </form>
        </section>
    @endif

    @if ($motorisation || $variantes->isNotEmpty())
        <p class="panier-total"><span>Total</span><span>{{ number_format($total, 2, ',', ' ') }} €</span></p>
    @endif
</div>
@endsection
