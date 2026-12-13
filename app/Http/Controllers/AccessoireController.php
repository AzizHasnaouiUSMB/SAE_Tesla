<?php

namespace App\Http\Controllers;

use App\Models\Accessoire;
use Illuminate\Http\Request;

class AccessoireController extends Controller
{
    // Page /accessoires : liste des accessoires à ajouter au panier
    public function index(Request $request)
    {
        $filtreMeilleuresVentes = $request->query('filtre') === 'meilleures-ventes';

        $accessoires = Accessoire::with('variantes.couleur', 'variantes.taille')
            ->has('variantes')
            // Filtre « Meilleures ventes » : accessoires présents dans un regroupement de ce nom
            ->when($filtreMeilleuresVentes, fn ($query) => $query->whereHas('regroupements',
                fn ($regroupement) => $regroupement->where('libelleregroupement', 'Meilleures ventes')))
            ->orderBy('nomaccessoire')
            ->get();

        return view('accessoires', [
            'accessoires' => $accessoires,
            'filtreActif' => $filtreMeilleuresVentes,
        ]);
    }
}