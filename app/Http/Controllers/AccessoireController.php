<?php

namespace App\Http\Controllers;

use App\Models\Accessoire;

class AccessoireController extends Controller
{
    // Page /accessoires : liste des accessoires à ajouter au panier
    public function index()
    {
        $accessoires = Accessoire::with('variantes.couleur', 'variantes.taille')
            ->has('variantes')
            ->orderBy('nomaccessoire')
            ->get();

        return view('accessoires', ['accessoires' => $accessoires]);
    }
}
