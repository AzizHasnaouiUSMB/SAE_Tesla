<?php

namespace App\Http\Controllers;

use App\Models\Adresse;
use App\Models\Client;
use App\Models\Pays;
use App\Models\TypeAdresse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Adresses du client connecté : ajout et modification
class AdresseController extends Controller
{
    public function ajouter()
    {
        return view('compte.adresse', ['adresse' => new Adresse(), 'pays' => Pays::orderBy('idpays')->get()]);
    }

    public function creer(Request $request)
    {
        $donnees = $this->valider($request);
        $client = $request->user();

        DB::transaction(function () use ($client, $donnees) {
            $adresse = new Adresse();
            $adresse->forceFill($donnees);
            // Les types d'adresse ont les mêmes libellés que les types de compte (Personnel, Business)
            $adresse->idtypeadresse = TypeAdresse::where('libelletypeadresse', $client->typeCompte->libelletypecompte)
                ->firstOrFail()->idtypeadresse;
            $adresse->save();

            $client->adresses()->attach($adresse->idadresse);
        });

        return redirect()->route('account')->with('message', 'Votre adresse a été ajoutée.');
    }

    public function modifier(Request $request, $id)
    {
        return view('compte.adresse', [
            'adresse' => $this->adresseDuClient($request->user(), $id),
            'pays' => Pays::orderBy('idpays')->get(),
        ]);
    }

    public function enregistrer(Request $request, $id)
    {
        $client = $request->user();
        $adresse = $this->adresseDuClient($client, $id);
        $adresse->forceFill($this->valider($request));

        if ($adresse->isDirty()) {
            DB::transaction(function () use ($client, $adresse) {
                if ($this->utiliseeAilleurs($client, $adresse)) {
                    // Une ancienne commande doit garder son adresse d'origine :
                    // on crée une nouvelle adresse et le client l'a à la place de l'ancienne
                    $nouvelle = $adresse->replicate();
                    $nouvelle->save();
                    $client->adresses()->detach($adresse->idadresse);
                    $client->adresses()->attach($nouvelle->idadresse);
                } else {
                    $adresse->save();
                }
            });
        }

        return redirect()->route('account')->with('message', 'Votre adresse a été mise à jour.');
    }

    // Cherche seulement parmi les adresses du client : celle d'un autre client donne une erreur 404
    private function adresseDuClient(Client $client, $id): Adresse
    {
        return $client->adresses->firstWhere('idadresse', $id) ?? abort(404);
    }

    // L'adresse sert-elle aussi à une commande, à un centre Tesla ou à un autre client ?
    private function utiliseeAilleurs(Client $client, Adresse $adresse): bool
    {
        foreach (['commande', 'commandeaccessoire', 'centretesla'] as $table) {
            if (DB::table('db_SAE.' . $table)->where('idadresse', $adresse->idadresse)->exists()) {
                return true;
            }
        }

        return DB::table('db_SAE.habiter')
            ->where('idadresse', $adresse->idadresse)
            ->where('idprospect', '<>', $client->idprospect)
            ->exists();
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'ligne1' => ['bail', 'required', 'string', 'max:100'],
            'ligne2' => ['bail', 'nullable', 'string', 'max:100'],
            // 4 ou 5 chiffres dans les 5 pays proposés
            'codepostal' => ['bail', 'required', 'string', 'regex:/^[0-9]{4,5}$/'],
            'ville' => ['bail', 'required', 'string', 'max:30'],
            'departement' => ['bail', 'required', 'string', 'max:100'],
            'idpays' => ['bail', 'required', Rule::in(Pays::pluck('idpays'))],
        ], [
            'ligne1.required' => "L'adresse est obligatoire.",
            'ligne1.*' => "L'adresse ne doit pas dépasser 100 caractères.",
            'ligne2.*' => 'Le complément ne doit pas dépasser 100 caractères.',
            'codepostal.required' => 'Le code postal est obligatoire.',
            'codepostal.*' => 'Le code postal doit contenir 4 ou 5 chiffres.',
            'ville.required' => 'La ville est obligatoire.',
            'ville.*' => 'La ville ne doit pas dépasser 30 caractères.',
            'departement.required' => 'Le département est obligatoire.',
            'departement.*' => 'Le département ne doit pas dépasser 100 caractères.',
            'idpays.*' => 'Choisissez un pays de la liste.',
        ]);
    }
}
