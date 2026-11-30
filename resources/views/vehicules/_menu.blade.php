{{-- Menu déroulant « Véhicules » : s'ouvre au survol (CSS), comme sur tesla.com --}}
@php
    $menuModeles = \App\Models\Modele::orderBy('idmodele')->get();
@endphp
<li class="menu-vehicules">
    {{-- Comme sur tesla.com, « Véhicules » ne mène nulle part : il ouvre seulement le menu --}}
    <span class="menu-vehicules-bouton">Véhicules</span>

    <div class="menu-vehicules-panneau">
        <ul class="menu-vehicules-grille">
            @foreach ($menuModeles as $m)
                <li class="menu-vehicules-item">
                    {{-- Image détourée rangée dans public/images/modeles/menu/ (même nom que la photo du modèle) --}}
                    <img src="{{ asset('images/modeles/menu/' . pathinfo($m->urlphoto, PATHINFO_FILENAME) . '.png') }}" alt="{{ $m->nommodele }}">
                    <span class="menu-vehicules-nom">{{ $m->nommodele }}</span>
                    <span class="menu-vehicules-liens">
                        <a href="{{ route('vehicules.show', $m->idmodele) }}">Découvrir</a>
                        <a href="{{ route('commande.configurer', $m->idmodele) }}">Commander</a>
                    </span>
                </li>
            @endforeach
        </ul>
    </div>
</li>
