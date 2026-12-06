<?php

namespace App\Http\Controllers;

use App\Models\Motorisation;
use App\Models\Option;
use App\Models\Variante;
use Illuminate\Http\Request;

// Le panier est dans la session :
// - 'commande.idmotorisation' : le véhicule choisi (rempli par CommandeController)
// - 'panier.accessoires'      : un tableau idvariante => quantité
class PanierController extends Controller
{
    public function index()
    {
        // Véhicule
        $motorisation = Motorisation::with('modele')->find(session('commande.idmotorisation'));
        $image = null;
        if ($motorisation) {
            // Photo dans la couleur choisie dans le configurateur
            $image = $motorisation->image(
                Option::whereIn('idoption', session('commande.options', []))->where('typeoption', 'Couleur extérieure')->first()
            );
        }

        // Accessoires
        $quantites = session('panier.accessoires', []);
        $variantes = Variante::with('accessoire', 'couleur', 'taille')
            ->whereIn('idvariante', array_keys($quantites))
            ->orderBy('idvariante')
            ->get();

        // Le stock a pu baisser depuis l'ajout : on ne garde que ce qui est encore disponible
        $panier = [];
        foreach ($variantes as $variante) {
            $quantite = min($quantites[$variante->idvariante], $variante->quantitestock);
            if ($quantite > 0) {
                $panier[$variante->idvariante] = $quantite;
            }
        }
        session(['panier.accessoires' => $panier]);
        $variantes = $variantes->whereIn('idvariante', array_keys($panier));

        $totalAccessoires = $variantes->sum(function ($variante) use ($panier) {
            return $variante->prixvariante * $panier[$variante->idvariante];
        });

        return view('panier', [
            'motorisation' => $motorisation,
            'image' => $image,
            'variantes' => $variantes,
            'quantites' => $panier,
            'stockModifie' => $panier != $quantites,
            'totalAccessoires' => $totalAccessoires,
            'total' => $totalAccessoires + ($motorisation ? session('commande.prixtotal', $motorisation->prixbase) : 0),
        ]);
    }

    // Bouton « Ajouter au panier » : ajoute 1 exemplaire
    public function ajouter(Request $request)
    {
        $request->validate(['idvariante' => ['required', 'integer', 'between:1,2147483647']]);

        $variante = Variante::findOrFail($request->input('idvariante'));
        $panier = session('panier.accessoires', []);
        $quantite = ($panier[$variante->idvariante] ?? 0) + 1;

        if ($quantite > $variante->quantitestock) {
            return back()->withErrors(['panier' => "Il n'y a pas assez de stock pour cet article."]);
        }

        $panier[$variante->idvariante] = $quantite;
        session(['panier.accessoires' => $panier]);

        return redirect()->route('panier')->with('message', "L'article a été ajouté au panier.");
    }

    public function modifier(Request $request, $id)
    {
        $panier = session('panier.accessoires', []);
        abort_unless(isset($panier[$id]), 404);

        $request->validate(['quantite' => ['required', 'integer', 'between:1,1000']], [
            'quantite.*' => "La quantité n'est pas valide.",
        ]);

        $quantite = (int) $request->input('quantite');
        if ($quantite > Variante::findOrFail($id)->quantitestock) {
            return redirect()->route('panier')->withErrors(['panier' => "Il n'y a pas assez de stock pour cet article."]);
        }

        $panier[$id] = $quantite;
        session(['panier.accessoires' => $panier]);

        return redirect()->route('panier');
    }

    public function retirer($id)
    {
        $panier = session('panier.accessoires', []);
        unset($panier[$id]);
        session(['panier.accessoires' => $panier]);

        return redirect()->route('panier');
    }

    public function retirerVehicule()
    {
        session()->forget(['commande.idmotorisation', 'commande.options', 'commande.prixtotal']);

        return redirect()->route('panier');
    }
}
