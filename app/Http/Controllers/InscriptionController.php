<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Prospect;
use App\Models\TypeCompte;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// Création d'un compte client personnel
class InscriptionController extends Controller
{
    public function formulaire()
    {
        return view('register');
    }

    // On vérifie les champs, on crée le compte et on connecte le client
    public function creer(Request $request)
    {
        // Les e-mails sont enregistrés en minuscules (la connexion cherche en minuscules)
        $email = $request->input('email');
        $request->merge(['email' => is_string($email) ? Str::lower($email) : $email]);

        $donnees = $request->validate([
            'first_name' => ['required', 'string', 'max:50'],
            'last_name' => ['required', 'string', 'max:50'],
            'email' => ['bail', 'required', 'string', 'email', 'max:100', function ($champ, $valeur, $erreur) {
                if ($this->compteExiste($valeur)) {
                    $erreur('Un compte existe déjà avec cet e-mail.');
                }
            }],
            // Mêmes exigences que celles affichées dans le formulaire (bcrypt ignore tout après 72 octets)
            'password' => ['bail', 'required', 'string', 'regex:/^(?=.*[0-9])(?=.*[a-zA-Z])(?=.*[^a-zA-Z0-9]).{8,}$/u',
                function ($champ, $valeur, $erreur) {
                    if (strlen($valeur) > 72) {
                        $erreur('Le mot de passe est trop long.');
                    }
                }, 'confirmed'],
        ], [
            'first_name.required' => 'Le prénom est obligatoire.',
            'first_name.*' => 'Le prénom ne doit pas dépasser 50 caractères.',
            'last_name.required' => 'Le nom est obligatoire.',
            'last_name.*' => 'Le nom ne doit pas dépasser 50 caractères.',
            'email.required' => "L'e-mail est obligatoire.",
            'email.max' => "L'e-mail ne doit pas dépasser 100 caractères.",
            'email.email' => "L'e-mail n'est pas valide.",
            'email.string' => "L'e-mail n'est pas valide.",
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.confirmed' => 'Les deux mots de passe sont différents.',
            'password.regex' => 'Le mot de passe ne respecte pas les exigences.',
            'password.string' => 'Le mot de passe ne respecte pas les exigences.',
        ]);

        try {
            $client = $this->creerCompte($donnees);
        } catch (UniqueConstraintViolationException $e) {
            // Le compte vient d'être créé par une autre requête (ex. double clic sur le bouton)
            return back()->withErrors(['email' => 'Un compte existe déjà avec cet e-mail.'])->onlyInput('first_name', 'last_name', 'email');
        }

        Auth::login($client);

        // Comme à la connexion : si une commande est commencée, on y retourne
        $defaut = session()->has('commande.idmotorisation') ? 'commande.recapitulatif' : 'account';

        return redirect()->intended(route($defaut));
    }

    private function compteExiste(string $email): bool
    {
        return Client::whereHas('prospect', function ($prospect) use ($email) {
            $prospect->where('email', $email);
        })->exists();
    }

    // Un client = une ligne dans prospect + une ligne dans client.
    // La transaction garantit que les deux sont écrites, ou aucune.
    private function creerCompte(array $donnees): Client
    {
        return DB::transaction(function () use ($donnees) {
            // Un prospect (ex. demande d'essai) a déjà une ligne : on la réutilise, car l'e-mail est unique
            $prospect = Prospect::where('email', $donnees['email'])->first() ?? new Prospect();
            $prospect->email = $donnees['email'];
            $prospect->prenomprospect = $donnees['first_name'];
            $prospect->nomprospect = $donnees['last_name'];
            $prospect->save();

            $client = new Client();
            $client->idprospect = $prospect->idprospect;
            $client->idtypecompte = TypeCompte::where('libelletypecompte', 'Personnel')->firstOrFail()->idtypecompte;
            $client->mdphash = Hash::make($donnees['password']); // jamais le mot de passe en clair
            $client->auth2fa = false;
            $client->save();

            return $client;
        });
    }
}
