<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Votre {{ $modele->nommodele }} | Tesla</title>
    <style>
        @page { margin: 30px 40px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #171a20; }
        .entete { width: 100%; }
        .logo { font-size: 18px; letter-spacing: 8px; font-weight: bold; }
        .date { text-align: right; color: #5c5e62; }
        h1 { font-size: 26px; font-weight: normal; text-align: center; margin: 20px 0 4px; }
        .livraison { text-align: center; color: #5c5e62; margin: 0 0 10px; }
        .photo { text-align: center; }
        .photo img { width: 100%; }
        table { width: 100%; border-collapse: collapse; }
        .stats td { width: 25%; text-align: center; padding: 10px 0; }
        .stats strong { font-size: 18px; font-weight: normal; }
        .stats span { display: block; color: #5c5e62; }
        h2 { font-size: 15px; font-weight: normal; border-bottom: 1px solid #d0d1d2; padding-bottom: 6px; margin-top: 20px; }
        .lignes td { padding: 6px 0; border-bottom: 1px solid #eeeeee; }
        .lignes .prix { text-align: right; white-space: nowrap; }
        .lignes small { color: #5c5e62; }
        .lignes .total td { font-size: 14px; font-weight: bold; border-bottom: none; padding-top: 10px; }
        .mentions { margin-top: 25px; font-size: 9px; color: #5c5e62; }
    </style>
</head>
<body>
@php
    // Même affichage des prix d'option que sur le récapitulatif : « Inclus », « 1 300 € » ou « 9,99 €/mois »
    $prixTexte = function ($option) {
        if ($option->pivot->tarification === 'Inclus' || $option->pivot->prixoption == 0) {
            return 'Inclus';
        }
        $prix = number_format($option->pivot->prixoption, $option->pivot->prixoption == floor($option->pivot->prixoption) ? 0 : 2, ',', ' ') . ' €';
        return $option->pivot->tarification === 'Abonnement mensuel' ? $prix . '/mois' : $prix;
    };
@endphp

    <table class="entete">
        <tr>
            <td class="logo">TESLA</td>
            <td class="date">Configuration du {{ now()->format('d/m/Y') }}</td>
        </tr>
    </table>

    <h1>Votre {{ $modele->nommodele }}</h1>
    <p class="livraison">{{ $motorisation->nommotorisation }} • Livraison estimée : {{ $motorisation->periodelivraisonprevue }}</p>

    @if ($image)
        <div class="photo"><img src="{{ $image }}" alt="{{ $modele->nommodele }}"></div>
    @endif

    {{-- Caractéristiques de la motorisation, pour comparer avec d'autres véhicules --}}
    <table class="stats">
        <tr>
            <td><strong>{{ $motorisation->autonomiewltp }} km</strong><span>Autonomie (WLTP)</span></td>
            <td><strong>{{ $motorisation->vitessemax }} km/h</strong><span>Vitesse maximale</span></td>
            <td><strong>{{ number_format($motorisation->acceleration0a100, 1, ',', ' ') }} s</strong><span>0 à 100 km/h</span></td>
            <td><strong>{{ $motorisation->rechargesupercharge15mn }} km</strong><span>Recharge en 15 min</span></td>
        </tr>
    </table>

    <h2>Récapitulatif</h2>
    <table class="lignes">
        <tr>
            <td>{{ $modele->nommodele }} {{ $motorisation->nommotorisation }}</td>
            <td class="prix">{{ number_format($motorisation->prixbase, 0, ',', ' ') }} €</td>
        </tr>
        @foreach ($options as $option)
            <tr>
                <td>{{ $option->nomoption }} <small>{{ $option->typeoption }}</small></td>
                <td class="prix">{{ $prixTexte($option) }}</td>
            </tr>
        @endforeach
        <tr class="total">
            <td>Prix du véhicule</td>
            <td class="prix">{{ number_format($prixTotal, 0, ',', ' ') }} €</td>
        </tr>
        @if ($abonnements->isNotEmpty())
            <tr>
                <td>Abonnements</td>
                <td class="prix">{{ number_format($abonnements->sum(fn ($o) => (float) $o->pivot->prixoption), 2, ',', ' ') }} €/mois</td>
            </tr>
        @endif
    </table>

    <h2>Mode de financement</h2>
    <p>{{ $financement['compte']->libelletypecompte }} : {{ $financement['libelle'] }}</p>

    <p class="mentions">
        Acompte de réservation : 250 € (déduit du prix du véhicule).
        Prix indicatifs à la date de la configuration. Ce document n'est pas un bon de commande.
    </p>
</body>
</html>