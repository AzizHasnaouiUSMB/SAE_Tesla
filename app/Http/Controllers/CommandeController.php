<?php

namespace App\Http\Controllers;

use App\Models\Modele;
use App\Models\Motorisation;
use Illuminate\Http\Request;

class CommandeController extends Controller
{
    // Page /vehicules/{id}/commander : choix de la motorisation (comme le configurateur Tesla)
    public function configurer(Request $request, $id)
    {
        $modele = Modele::findOrFail($id);
        $motorisations = $modele->motorisations()->orderBy('prixbase')->get();

        // Motorisation choisie : celle passée dans l'URL (?motorisation=...), sinon la moins chère
        $choisie = $motorisations->firstWhere('idmotorisation', $request->query('motorisation'))
            ?? $motorisations->first();

        // Photos de la motorisation choisie (extérieur, intérieur) ; ?vue=1 affiche la 2e photo
        $photos = $choisie->photosDisponibles();
        $vue = (int) $request->query('vue', 0);
        $photo = $photos[$vue] ?? $photos->first();

        // S'il n'y a aucune photo pour cette motorisation, on prend celle du modèle
        $image = $photo ? $photo->url : $modele->urlphoto;

        return view('commande.configurer', [
            'modele' => $modele,
            'motorisations' => $motorisations,
            'choisie' => $choisie,
            'photos' => $photos,
            'vue' => $vue,
            'image' => $image,
        ]);
    }

    // Bouton « Commander » : on retient la motorisation choisie et on passe au récapitulatif
    public function demarrer(Request $request)
    {
        $motorisation = Motorisation::findOrFail($request->input('idmotorisation'));

        session(['commande.idmotorisation' => $motorisation->idmotorisation]);

        return redirect()->route('commande.recapitulatif');
    }

    // Page /commande : récapitulatif de la commande en cours
    public function recapitulatif()
    {
        $idMotorisation = session('commande.idmotorisation');

        // Aucune commande commencée : retour à l'accueil
        if (!$idMotorisation) {
            return redirect()->route('accueil');
        }

        $motorisation = Motorisation::findOrFail($idMotorisation);

        // Vue extérieure de la motorisation, sinon la photo du modèle
        $photo = $motorisation->photosDisponibles()->first();
        $image = $photo ? $photo->url : $motorisation->modele->urlphoto;

        return view('commande.recapitulatif', [
            'motorisation' => $motorisation,
            'modele' => $motorisation->modele,
            'image' => $image,
        ]);
    }
}
