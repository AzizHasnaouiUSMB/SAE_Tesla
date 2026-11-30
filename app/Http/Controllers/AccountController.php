<?php

namespace App\Http\Controllers;

use App\Models\Prospect;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    // Page /compte : informations du client connecté
    public function index(Request $request)
    {
        // Le client connecté ; load() charge aussi les tables liées dont la vue a besoin
        $client = $request->user()->load('prospect', 'typeCompte', 'business', 'adresses.pays', 'adresses.typeAdresse');

        return view('compte', ['client' => $client]);
    }

    // Formulaire de modification du profil (nom, e-mail, téléphone)
    public function modifier(Request $request)
    {
        return view('compte.profil', ['prospect' => $request->user()->prospect]);
    }

    public function enregistrer(Request $request)
    {
        $prospect = $request->user()->prospect;

        // Les e-mails sont enregistrés en minuscules (la connexion cherche en minuscules)
        $email = $request->input('email');
        $request->merge(['email' => is_string($email) ? Str::lower($email) : $email]);
        $emailChange = $request->input('email') !== $prospect->email;

        $regles = [
            'prenom' => ['bail', 'required', 'string', 'max:50'],
            'nom' => ['bail', 'required', 'string', 'max:50'],
            'email' => ['bail', 'required', 'string', 'email', 'max:100', function ($champ, $valeur, $erreur) use ($prospect) {
                $dejaPris = Prospect::where('email', $valeur)->where('idprospect', '<>', $prospect->idprospect)->exists();
                if ($dejaPris) {
                    $erreur('Cet e-mail est déjà utilisé.');
                }
            }],
            'telephone' => ['bail', 'nullable', 'string', 'max:20', 'regex:/^\+?[0-9 .()-]{6,}$/'],
        ];

        // L'e-mail sert à se connecter : pour le changer, il faut redonner son mot de passe
        if ($emailChange) {
            $regles['current_password'] = ['bail', 'required', 'string', 'current_password'];
        }

        $donnees = $request->validate($regles, [
            'prenom.required' => 'Le prénom est obligatoire.',
            'prenom.*' => 'Le prénom ne doit pas dépasser 50 caractères.',
            'nom.required' => 'Le nom est obligatoire.',
            'nom.*' => 'Le nom ne doit pas dépasser 50 caractères.',
            'email.required' => "L'e-mail est obligatoire.",
            'email.max' => "L'e-mail ne doit pas dépasser 100 caractères.",
            'email.string' => "L'e-mail n'est pas valide.",
            'email.email' => "L'e-mail n'est pas valide.",
            'telephone.*' => "Le numéro de téléphone n'est pas valide.",
            'current_password.required' => 'Saisissez votre mot de passe pour changer d\'e-mail.',
            'current_password.*' => 'Le mot de passe est incorrect.',
        ]);

        $prospect->prenomprospect = $donnees['prenom'];
        $prospect->nomprospect = $donnees['nom'];
        $prospect->email = $donnees['email'];
        $prospect->numtel = $donnees['telephone'] ?? null;

        try {
            DB::transaction(fn () => $prospect->save());
        } catch (UniqueConstraintViolationException $e) {
            // Quelqu'un a pris cet e-mail entre la vérification et l'enregistrement
            return back()->withErrors(['email' => 'Cet e-mail est déjà utilisé.'])->withInput($request->except('current_password'));
        }

        if ($emailChange) {
            $request->session()->regenerate();
        }

        return redirect()->route('account')->with('message', 'Votre profil a été mis à jour.');
    }

    // Page /compte/commandes : véhicules et accessoires déjà commandés par le client connecté
    public function commandes(Request $request)
    {
        $commandes = $request->user()->commandes()
            ->with('statut', 'voiture.vehicule.motorisation.modele')
            ->with('accessoires.lignes.variante.accessoire', 'accessoires.lignes.variante.taille', 'accessoires.lignes.variante.couleur')
            ->orderByDesc('datecommande')
            ->orderByDesc('idcommande')
            ->get();

        return view('compte.commandes', ['commandes' => $commandes]);
    }
}
