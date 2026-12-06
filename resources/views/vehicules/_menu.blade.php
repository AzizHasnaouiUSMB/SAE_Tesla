{{-- Menu déroulant « Véhicules » : s'ouvre au survol (CSS), comme sur tesla.com --}}
@php
    $menuModeles = \App\Models\Modele::orderBy('idmodele')->get();
@endphp

<li class="menu-vehicules">
    <span class="menu-vehicules-bouton">Véhicules</span>

    <div class="menu-vehicules-panneau">
        <div class="menu-vehicules-conteneur">
            
            {{-- COLONNE GAUCHE : Grille des véhicules + Véhicules disponibles --}}
            <ul class="menu-vehicules-grille">
                @foreach ($menuModeles as $m)
                    <li class="menu-vehicules-item">
                        <img src="{{ asset('images/modeles/menu/' . pathinfo($m->urlphoto, PATHINFO_FILENAME) . '.png') }}" alt="{{ $m->nommodele }}">
                        <span class="menu-vehicules-nom">{{ $m->nommodele }}</span>
                        <span class="menu-vehicules-liens">
                            <a href="{{ route('vehicules.show', $m->idmodele) }}">Découvrir</a>
                            
                            {{-- Adaptation selon le modèle comme sur le visuel --}}
                            @if (stripos($m->nommodele, 'roadster') !== false)
                                <a href="{{ route('commande.configurer', $m->idmodele) }}">Réserver</a>
                            @elseif (stripos($m->nommodele, 'cybertruck') === false)
                                <a href="{{ route('commande.configurer', $m->idmodele) }}">Commander</a>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>

            {{-- COLONNE DROITE : Liens rapides séparés par un trait vertical --}}
            <ul class="menu-vehicules-liens-droite">
                <li><a href="{{ route('essai') }}">Essais</a></li>
                <li><a href="#">Reprise</a></li>
                <li><a href="#">Rapport sur la sécurité des véhicules</a></li>
                <li><a href="#">Planificateur de voyage</a></li>
                <li><a href="#">Comparer</a></li>
                <li><a href="#">Véhicules de société</a></li>
                <li><a href="#">Tesla Conduite Assistée</a></li>
                <li><a href="#">Nous, Robot</a></li>
                <li><a href="#">Calculateur de coût de possession</a></li>
                <li><a href="#">Model S</a></li>
                <li><a href="#">Model X</a></li>
            </ul>

        </div>
    </div>
</li>