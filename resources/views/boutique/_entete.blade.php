{{-- Barre des grandes catégories de la boutique + fil d'Ariane --}}
<nav class="boutique-nav" aria-label="Catégories de la boutique">
    @foreach ($principales as $p)
        <a href="{{ $urls[$p->idcategorie] }}"
           class="{{ $filAriane->isNotEmpty() && $filAriane->first()->idcategorie === $p->idcategorie ? 'actif' : '' }}">{{ $p->libellecategorie }}</a>
    @endforeach
    <a href="{{ route('accessoires') }}">Tous les accessoires</a>
</nav>

@if ($filAriane->isNotEmpty())
    <nav class="boutique-ariane" aria-label="Fil d'Ariane">
        <a href="{{ route('boutique') }}">Boutique</a>
        @foreach ($filAriane as $c)
            <span>/</span>
            @if ($loop->last && empty($dansProduit))
                <strong>{{ $c->libellecategorie }}</strong>
            @else
                <a href="{{ $urls[$c->idcategorie] }}">{{ $c->libellecategorie }}</a>
            @endif
        @endforeach
    </nav>
@endif
