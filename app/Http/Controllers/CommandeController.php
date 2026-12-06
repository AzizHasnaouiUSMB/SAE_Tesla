<?php

namespace App\Http\Controllers;

use App\Models\Modele;
use App\Models\Motorisation;
use Illuminate\Http\Request;

class CommandeController extends Controller
{
    // Ordre des sections d'options dans le configurateur (comme sur tesla.com)
    const SECTIONS = [
        'Couleur extérieure' => 'Peinture',
        'Jantes' => 'Jantes',
        'Couleur intérieure' => 'Intérieur',
        'Configuration des sièges' => 'Sièges',
        'Crochet d\'attelage' => 'Crochet d\'attelage',
        'Aide à la conduite' => 'Aide à la conduite',
        'Connectivité' => 'Connectivité',
    ];

    // Type d'option facultatif où un seul choix est possible à la fois
    const TYPE_EXCLUSIF = 'Aide à la conduite';

    // Page /vehicules/{id}/commander : choix de la motorisation et des options
    public function configurer(Request $request, $id)
    {
        $modele = Modele::findOrFail($id);
        $motorisations = $modele->motorisations()->orderBy('prixbase')->get();

        // Motorisation choisie : celle passée dans l'URL (?motorisation=...), sinon la moins chère
        $choisie = $motorisations->firstWhere('idmotorisation', $request->query('motorisation'))
            ?? $motorisations->first();

        // Options de cette motorisation, avec leurs fonctionnalités, rangées par section
        $options = $choisie->options()->with('caracteristiques')->get();
        $sections = [];
        foreach (self::SECTIONS as $type => $titre) {
            $groupe = $options->where('typeoption', $type)->values();
            if ($groupe->isNotEmpty()) {
                $sections[] = [
                    'titre' => $titre,
                    'obligatoire' => (bool) $groupe->first()->pivot->estobligatoire,
                    'options' => $groupe,
                ];
            }
        }

        // Options cochées au départ : celles de l'URL (?options[]=...), sinon celles de série
        $cochees = $this->optionsChoisies($choisie, (array) $request->query('options', []))
            ->pluck('idoption')->all();

        return view('commande.configurer', [
            'modele' => $modele,
            'motorisations' => $motorisations,
            'choisie' => $choisie,
            'sections' => $sections,
            'cochees' => $cochees,
            'photos' => $choisie->photosDisponibles(),
        ]);
    }

    // Bouton « Commander » : on retient la motorisation et les options, puis on passe au récapitulatif
    public function demarrer(Request $request)
    {
        $motorisation = Motorisation::findOrFail($request->input('idmotorisation'));
        $options = $this->optionsChoisies($motorisation, (array) $request->input('options', []));

        session([
            'commande.idmotorisation' => $motorisation->idmotorisation,
            'commande.options' => $options->pluck('idoption')->all(),
            'commande.prixtotal' => $this->prixTotal($motorisation, $options),
        ]);

        return redirect()->route('commande.recapitulatif');
    }

    // Page /commande : récapitulatif de la configuration (options, prix, livraison)
    public function recapitulatif()
    {
        $idMotorisation = session('commande.idmotorisation');

        // Aucune commande commencée : retour à l'accueil
        if (!$idMotorisation) {
            return redirect()->route('accueil');
        }

        $motorisation = Motorisation::findOrFail($idMotorisation);
        $options = $this->optionsChoisies($motorisation, session('commande.options', []));

        return view('commande.recapitulatif', [
            'motorisation' => $motorisation,
            'modele' => $motorisation->modele,
            'image' => $motorisation->image($options->firstWhere('typeoption', 'Couleur extérieure')),
            'options' => $options,
            'prixTotal' => $this->prixTotal($motorisation, $options),
            'abonnements' => $options->filter(fn ($o) => $o->pivot->tarification === 'Abonnement mensuel'),
        ]);
    }

    // Garde seulement les options vraiment proposées pour cette motorisation.
    // Pour chaque type obligatoire (couleur, jantes...), il en faut une : sinon on prend celle de série.
    private function optionsChoisies(Motorisation $motorisation, array $ids)
    {
        $ids = array_map('intval', $ids);
        $proposees = $motorisation->options()->get();
        $choisies = collect();

        foreach ($proposees->groupBy('typeoption') as $groupe) {
            $cochees = $groupe->filter(fn ($o) => in_array($o->idoption, $ids));

            if ($groupe->first()->pivot->estobligatoire) {
                // Une seule option possible : celle cochée, sinon celle « Inclus », sinon la première
                $choisies->push(
                    $cochees->first()
                    ?? $groupe->first(fn ($o) => $o->pivot->tarification === 'Inclus')
                    ?? $groupe->first()
                );
            } elseif ($groupe->first()->typeoption === self::TYPE_EXCLUSIF) {
                // Comme sur tesla.com : la Conduite automatique contient déjà l'Autopilot amélioré,
                // on ne garde donc que la plus complète (la plus chère) des deux
                $choisies = $choisies->merge($cochees->sortByDesc(fn ($o) => (float) $o->pivot->prixoption)->take(1));
            } else {
                // Options facultatives (attelage, conduite automatique...) : toutes celles cochées
                $choisies = $choisies->merge($cochees);
            }
        }

        return $choisies->sortBy('idoption')->values();
    }

    // Prix du véhicule = prix de la motorisation + options à prix fixe (les abonnements sont payés chaque mois)
    private function prixTotal(Motorisation $motorisation, $options)
    {
        return $motorisation->prixbase + $options
            ->filter(fn ($o) => $o->pivot->tarification === 'Prix fixe')
            ->sum(fn ($o) => (float) $o->pivot->prixoption);
    }
}
