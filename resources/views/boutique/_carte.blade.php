{{-- Carte d'un article dans une grille (comme shop.tesla.com) --}}
<li class="boutique-carte">
    <a href="{{ route('boutique.produit', $carte->accessoire->idaccessoire) }}" class="boutique-carte-image">
        @if ($carte->epuise)
            <span class="boutique-epuise">Stock épuisé</span>
        @endif
        @if ($carte->image)
            <img src="{{ asset(ltrim($carte->image, '/')) }}" alt="{{ $carte->accessoire->nomaccessoire }}" loading="lazy">
        @endif
    </a>

    <div class="boutique-carte-texte">
        <a href="{{ route('boutique.produit', $carte->accessoire->idaccessoire) }}">{{ $carte->accessoire->nomaccessoire }}</a>

        {{-- Pastilles des couleurs disponibles --}}
        @if ($carte->couleurs->count() > 1)
            <span class="boutique-pastilles">
                @foreach ($carte->couleurs as $c)
                    <a href="{{ route('boutique.produit', [$carte->accessoire->idaccessoire, 'couleur' => \Illuminate\Support\Str::slug($c->libellecouleur)]) }}"
                       class="boutique-pastille" style="background: {{ $teintes[$c->libellecouleur] ?? '#cccccc' }}"
                       title="{{ $c->libellecouleur }}"></a>
                @endforeach
            </span>
        @endif
    </div>
    <span class="boutique-prix">{{ number_format($carte->prix, $carte->prix == floor($carte->prix) ? 0 : 2, ',', ' ') }} €</span>
</li>
