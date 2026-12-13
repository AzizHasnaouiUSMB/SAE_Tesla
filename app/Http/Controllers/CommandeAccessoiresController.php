<?php

namespace App\Http\Controllers;

use App\Models\Adresse;
use App\Models\CarteBancaire;
use App\Models\Commande;
use App\Models\CommandeAccessoire;
use App\Models\LigneCommande;
use App\Models\Paiement;
use App\Models\Variante;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// Tâche 36 : le client connecté commande les accessoires de son panier (paiement par carte, simulé).
class CommandeAccessoiresController extends Controller
{
    public function formulaire(Request $request)
    {
        $quantites = session('panier.accessoires', []);
        if (!$quantites) {
            return redirect()->route('panier');
        }

        $variantes = Variante::with('accessoire', 'couleur', 'taille')
            ->whereIn('idvariante', array_keys($quantites))
            ->orderBy('idvariante')
            ->get();

        return view('commande.accessoires', [
            // Adresses et cartes non expirées du client, comme pour l'acompte du véhicule
            'paiement' => AcompteController::formulaire($request->user()),
            'variantes' => $variantes,
            'quantites' => $quantites,
            'total' => $variantes->sum(fn ($v) => $v->prixvariante * $quantites[$v->idvariante]),
        ]);
    }

    public function commander(Request $request)
    {
        $quantites = session('panier.accessoires', []);
        if (!$quantites) {
            return redirect()->route('panier');
        }

        $client = $request->user();
        $formulaire = AcompteController::formulaire($client);
        $mesAdresses = $formulaire['adresses']->pluck('idadresse')->map(fn ($id) => (string) $id)->all();
        $nouvelleCarte = $request->input('carte') === 'nouvelle';

        // Numéro de carte sans espaces ni tirets avant la vérification
        if (is_string($request->input('carte_numero'))) {
            $request->merge(['carte_numero' => preg_replace('/[\s\-]+/', '', $request->input('carte_numero'))]);
        }

        $annee = (int) date('Y');
        $regles = [
            'idadresse' => ['required', Rule::in($mesAdresses)],
            'carte' => ['required', Rule::in(array_merge(['nouvelle'], $formulaire['cartes']->pluck('idcarte')->map(fn ($id) => (string) $id)->all()))],
            'carte_cvv' => ['required', 'string', 'regex:/^[0-9]{3,4}$/'],
        ];

        // Nouvelle carte : mêmes vérifications que pour l'acompte
        if ($nouvelleCarte) {
            $regles += [
                'carte_titulaire' => ['required', 'string', 'max:100'],
                'carte_numero' => ['bail', 'required', 'string', 'regex:/^[0-9]{13,19}$/', function ($champ, $valeur, $erreur) {
                    if (!CommandeController::numeroCarteValide($valeur)) {
                        $erreur("Le numéro de carte n'est pas valide.");
                    }
                }],
                'carte_mois' => ['bail', 'required', 'integer', 'between:1,12', function ($champ, $valeur, $erreur) use ($request, $annee) {
                    if ((int) $request->input('carte_annee') === $annee && (int) $valeur < (int) date('n')) {
                        $erreur('La carte est expirée.');
                    }
                }],
                'carte_annee' => ['required', 'integer', 'between:' . $annee . ',' . ($annee + 15)],
            ];
        }

        $donnees = $request->validate($regles, [
            'idadresse.*' => 'Choisissez une adresse de facturation.',
            'carte.*' => 'Choisissez une carte.',
            'carte_cvv.required' => 'Le code CVV est obligatoire.',
            'carte_cvv.*' => 'Le code CVV doit contenir 3 ou 4 chiffres.',
            'carte_titulaire.*' => 'Le nom figurant sur la carte est obligatoire.',
            'carte_numero.required' => 'Le numéro de la carte est obligatoire.',
            'carte_numero.*' => "Le numéro de carte n'est pas valide.",
            'carte_mois.required' => "Choisissez le mois d'expiration.",
            'carte_mois.integer' => "Choisissez le mois d'expiration.",
            'carte_mois.between' => "Choisissez le mois d'expiration.",
            'carte_annee.*' => "Choisissez l'année d'expiration.",
        ]);

        // Paiement simulé (aucune banque n'est appelée) : tout est enregistré, ou rien
        $commande = DB::transaction(function () use ($client, $donnees, $quantites, $nouvelleCarte) {
            $aujourdhui = now()->toDateString();

            // Stock relu et verrouillé : deux clients ne peuvent pas acheter le dernier article
            $variantes = Variante::whereIn('idvariante', array_keys($quantites))->lockForUpdate()->get();
            if ($variantes->count() !== count($quantites)
                || $variantes->contains(fn ($v) => $quantites[$v->idvariante] > $v->quantitestock)) {
                throw ValidationException::withMessages(['stock' => "Il n'y a plus assez de stock pour un des articles. Vérifiez votre panier."]);
            }
            $total = $variantes->sum(fn ($v) => $v->prixvariante * $quantites[$v->idvariante]);

            // Nouvelle carte : seuls les 4 derniers chiffres sont gardés, jamais le CVV
            if ($nouvelleCarte) {
                $carte = new CarteBancaire();
                $carte->idprospect = $client->idprospect;
                $carte->nomtitulaire = $donnees['carte_titulaire'];
                $carte->numerocb = substr($donnees['carte_numero'], -4);
                $carte->moisexpiration = (int) $donnees['carte_mois'];
                $carte->anneeexpiration = (int) $donnees['carte_annee'];
                $carte->save();
                $idCarte = $carte->idcarte;
            } else {
                $idCarte = (int) $donnees['carte'];
            }

            $commande = new Commande();
            $commande->idadresse = (int) $donnees['idadresse']; // facturation
            $commande->idprospect = $client->idprospect;
            $commande->idstatutcommande = DB::table('db_SAE.statutcommande')->where('libellestatutcommande', 'Payée')->value('idstatutcommande');
            $commande->datecommande = $aujourdhui;
            $commande->montanttotal = $total;
            $commande->save();

            $accessoires = new CommandeAccessoire();
            $accessoires->idcommande = $commande->idcommande;
            $accessoires->idadresse = (int) $donnees['idadresse']; // livrée à l'adresse de facturation
            $accessoires->fraislivraison = 0;
            $accessoires->save();

            foreach ($variantes as $variante) {
                $ligne = new LigneCommande();
                $ligne->idcommande = $commande->idcommande;
                $ligne->idvariante = $variante->idvariante;
                $ligne->qte = $quantites[$variante->idvariante];
                $ligne->prixunitaire = $variante->prixvariante;
                $ligne->save();

                $variante->decrement('quantitestock', $ligne->qte);
            }

            $paiement = new Paiement();
            $paiement->idcommande = $commande->idcommande;
            $paiement->idmodepaiement = DB::table('db_SAE.modepaiement')->where('libellemodepaiement', 'Carte bancaire')->value('idmodepaiement');
            $paiement->idcarte = $idCarte;
            $paiement->montantpaiement = $total;
            $paiement->datepaiement = $aujourdhui;
            $paiement->save();

            return $commande;
        });

        // Les articles sont commandés : ils quittent le panier (le véhicule y reste)
        session()->forget('panier.accessoires');

        return redirect()->route('panier.confirmation', $commande->idcommande);
    }

    public function confirmation(Request $request, $id)
    {
        $commande = Commande::with('statut', 'accessoires.lignes.variante.accessoire')
            ->where('idprospect', $request->user()->idprospect)
            ->whereHas('accessoires')
            ->findOrFail($id);

        return view('commande.confirmation-accessoires', [
            'commande' => $commande,
            'livraison' => Adresse::with('pays')->find($commande->accessoires->idadresse),
        ]);
    }
}