<?php

namespace App\Http\Controllers;


use App\Models\Beer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BeerController extends Controller
{

    public function index(){
    	return view ("beer-list", ['beers'=>Beer::all() ]);
    }

    public function add()
    {
        return view('beer-add');
    }

    public function save(Request $request)
    {
        // On vérifie que le nom et le degré ne sont pas vides
        if ($request->input('name') == '' || $request->input('degree') == '') {
            return redirect('beer/add')->withInput();
        } else {
            // Récupération des champs du formulaire
            $name = $request->input('name');
            $degree = $request->input('degree');

            // Appel sécurisé de la procédure SQL (ordre : p_name, p_degree)
            DB::statement('CALL add_beer(?, ?)', [$name, $degree]);

            // Redirection vers la liste des bières
            return redirect('beers');
        }
    }

}