<?php

namespace App\Http\Controllers;

use App\Models\Modele;

class ModeleController extends Controller
{
    // Page /vehicules : carrousel des modèles
    public function index()
    {
        // Comme sur tesla.com, on ne montre que Model 3 et Model Y (les modèles qu'on peut essayer).
        // Model S et Model X restent accessibles par le menu « Véhicules ».
        $modeles = Modele::with('motorisations')
            ->where('essaipossible', true)
            ->orderBy('idmodele')
            ->get();

        return view('vehicules.index', ['modeles' => $modeles]);
    }

    // Page /vehicules/{id} : un modèle et ses versions (motorisations)
    public function show($id)
    {
        $modele = Modele::findOrFail($id);
        $motorisations = $modele->motorisations()->orderBy('prixbase')->get();

        return view('vehicules.show', [
            'modele' => $modele,
            'motorisations' => $motorisations,
        ]);
    }
}
