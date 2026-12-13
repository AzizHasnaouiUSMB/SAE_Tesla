<?php

namespace App\Http\Controllers;

use App\Models\CarteBancaire;
use App\Models\CentreTesla;
use App\Models\Client;
use App\Models\Commande;
use App\Models\CommandeVoiture;
use App\Models\Configuration;
use App\Models\Motorisation;
use App\Models\Paiement;
use App\Models\Vehicule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

// Tâches 16 et 19 : le client connecté paie l'acompte de 250 € de son véhicule neuf,
// par carte bancaire ou (compte personnel seulement) avec Stripe. La commande est alors enregistrée.
class AcompteController extends Controller
{
    // Montant de l'acompte de réservation (déduit du prix du véhicule)
    const ACOMPTE = 250;

    // Données du formulaire de paiement affiché sur le récapitulatif pour un client connecté
    public static function formulaire(Client $client): array
    {
        $annee = (int) date('Y');
        $mois = (int) date('n');

        return [
            'centres' => CentreTesla::orderBy('nomcentre')->get(),
            'adresses' => $client->adresses()->with('pays')->get(),
            // Cartes enregistrées et pas encore expirées
            'cartes' => CarteBancaire::where('idprospect', $client->idprospect)
                ->where(fn ($q) => $q->where('anneeexpiration', '>', $annee)
                    ->orWhere(fn ($q) => $q->where('anneeexpiration', $annee)->where('moisexpiration', '>=', $mois)))
                ->orderByDesc('idcarte')
                ->get(),
            'stripe' => self::stripePossible($client),
        ];
    }

    // Le paiement par prestataire n'est proposé qu'aux comptes personnels (tâche 19)
    private static function stripePossible(Client $client): bool
    {
        return $client->typeCompte->libelletypecompte === 'Personnel';
    }

    // Bouton « Payer l'acompte » du récapitulatif
    public function payer(Request $request)
    {
        if (!session('commande.idmotorisation')) {
            return redirect()->route('accueil');
        }

        $client = $request->user();
        $stripe = $request->input('mode') === 'stripe';
        $nouvelleCarte = !$stripe && $request->input('carte') === 'nouvelle';

        // Numéro de carte sans espaces ni tirets avant la vérification
        if (is_string($request->input('carte_numero'))) {
            $request->merge(['carte_numero' => preg_replace('/[\s\-]+/', '', $request->input('carte_numero'))]);
        }

        $annee = (int) date('Y');
        $regles = [
            'idcentre' => ['required', 'integer', Rule::in(CentreTesla::pluck('idcentre')->all())],
            // Adresse de facturation : une des adresses du client
            'idadresse' => ['required', 'integer', Rule::in($client->adresses()->pluck('db_SAE.adresse.idadresse')->all())],
            'mode' => ['required', Rule::in(self::stripePossible($client) ? ['carte', 'stripe'] : ['carte'])],
        ];

        if (!$stripe) {
            $formulaire = self::formulaire($client);
            $regles['carte'] = ['required', Rule::in(array_merge(['nouvelle'], $formulaire['cartes']->pluck('idcarte')->map(fn ($id) => (string) $id)->all()))];
            $regles['carte_cvv'] = ['required', 'string', 'regex:/^[0-9]{3,4}$/'];
        }

        // Nouvelle carte : mêmes vérifications que lors de la création du compte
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
            'idcentre.*' => 'Choisissez un centre de livraison.',
            'idadresse.*' => 'Choisissez une adresse de facturation.',
            'mode.*' => 'Choisissez un mode de paiement.',
            'carte.*' => 'Choisissez une carte.',
            'carte_cvv.required' => 'Le code CVV est obligatoire.',
            'carte_cvv.*' => 'Le code CVV doit contenir 3 ou 4 chiffres.',
            'carte_titulaire.required' => 'Le nom figurant sur la carte est obligatoire.',
            'carte_titulaire.*' => 'Le nom figurant sur la carte ne doit pas dépasser 100 caractères.',
            'carte_numero.required' => 'Le numéro de la carte est obligatoire.',
            'carte_numero.*' => "Le numéro de carte n'est pas valide.",
            'carte_mois.required' => "Choisissez le mois d'expiration.",
            'carte_mois.integer' => "Choisissez le mois d'expiration.",
            'carte_mois.between' => "Choisissez le mois d'expiration.",
            'carte_annee.*' => "Choisissez l'année d'expiration.",
        ]);

        if ($stripe) {
            return $this->allerSurStripe($client, (int) $donnees['idcentre'], (int) $donnees['idadresse']);
        }

        // Paiement par carte (simulé : aucune banque n'est appelée). Le numéro complet et le CVV
        // ne sont enregistrés nulle part : une nouvelle carte est gardée comme à la création du compte.
        $commande = DB::transaction(function () use ($client, $donnees, $nouvelleCarte) {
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

            return $this->enregistrerCommande($client, (int) $donnees['idcentre'], (int) $donnees['idadresse'], 'Carte bancaire', $idCarte);
        });
        $this->viderVehiculeDuPanier();

        return redirect()->route('commande.confirmation', $commande->idcommande);
    }

    // Paiement avec Stripe : on crée une page de paiement Stripe Checkout et on y envoie le client
    private function allerSurStripe(Client $client, int $idCentre, int $idAdresse)
    {
        $secret = config('services.stripe.secret');
        if (!$secret) {
            return back()->withErrors(['mode' => "Le paiement avec Stripe n'est pas disponible pour le moment."]);
        }

        $motorisation = Motorisation::with('modele')->findOrFail(session('commande.idmotorisation'));

        $reponse = Http::asForm()->withToken($secret)->post('https://api.stripe.com/v1/checkout/sessions', [
            'mode' => 'payment',
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'eur',
                    'unit_amount' => self::ACOMPTE * 100, // en centimes
                    'product_data' => ['name' => 'Acompte de réservation ' . $motorisation->modele->nommodele . ' ' . $motorisation->nommotorisation],
                ],
            ]],
            'customer_email' => $client->prospect->email,
            'client_reference_id' => (string) $client->idprospect,
            // Stripe remplace {CHECKOUT_SESSION_ID} par l'identifiant du paiement
            'success_url' => route('commande.acompte.stripe') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('commande.recapitulatif'),
        ]);

        if (!$reponse->successful() || !$reponse->json('url')) {
            return back()->withErrors(['mode' => "Le paiement avec Stripe n'a pas pu commencer. Réessayez ou payez par carte."]);
        }

        // On retient le paiement attendu et les choix du client pour le retour de Stripe
        session(['acompte.stripe' => [
            'id' => $reponse->json('id'),
            'idcentre' => $idCentre,
            'idadresse' => $idAdresse,
        ]]);

        return redirect()->away($reponse->json('url'));
    }

    // Retour de Stripe après le paiement : on vérifie auprès de Stripe qu'il est bien payé
    public function retourStripe(Request $request)
    {
        // pull : le paiement attendu est retiré de la session, une page rechargée ne crée pas 2 commandes
        $attendu = session()->pull('acompte.stripe');
        $client = $request->user();

        if (!$attendu || $request->query('session_id') !== $attendu['id'] || !session('commande.idmotorisation')) {
            return redirect()->route('commande.recapitulatif')->withErrors(['mode' => "Ce paiement Stripe n'est pas reconnu."]);
        }

        $reponse = Http::withToken(config('services.stripe.secret'))
            ->get('https://api.stripe.com/v1/checkout/sessions/' . urlencode($attendu['id']));

        $paye = $reponse->successful()
            && $reponse->json('payment_status') === 'paid'
            && $reponse->json('amount_total') === self::ACOMPTE * 100
            && $reponse->json('currency') === 'eur'
            && $reponse->json('client_reference_id') === (string) $client->idprospect;

        if (!$paye) {
            return redirect()->route('commande.recapitulatif')->withErrors(['mode' => "Le paiement Stripe n'a pas été validé. Aucun montant n'a été enregistré."]);
        }

        $commande = DB::transaction(fn () => $this->enregistrerCommande($client, $attendu['idcentre'], $attendu['idadresse'], 'Stripe', null));
        $this->viderVehiculeDuPanier();

        return redirect()->route('commande.confirmation', $commande->idcommande);
    }

    // Page de confirmation après le paiement de l'acompte
    public function confirmation(Request $request, $id)
    {
        $commande = Commande::with('statut', 'voiture.vehicule.motorisation.modele')
            ->where('idprospect', $request->user()->idprospect)
            ->whereHas('voiture')
            ->findOrFail($id);

        return view('commande.confirmation', [
            'commande' => $commande,
            'acompte' => self::ACOMPTE,
        ]);
    }

    // Le véhicule est commandé : il n'est plus dans le panier (les accessoires y restent)
    private function viderVehiculeDuPanier(): void
    {
        session()->forget(['commande.idmotorisation', 'commande.options', 'commande.prixtotal', 'commande.idtypecompte', 'commande.idtypefinancement']);
    }

    // Enregistre la commande du véhicule configuré (gardé en session) et le paiement de l'acompte.
    // À appeler dans une transaction : tout est enregistré, ou rien.
    private function enregistrerCommande(Client $client, int $idCentre, int $idAdresse, string $modePaiement, ?int $idCarte): Commande
    {
        $motorisation = Motorisation::findOrFail(session('commande.idmotorisation'));
        $options = CommandeController::optionsChoisies($motorisation, session('commande.options', []));
        $prix = CommandeController::prixTotal($motorisation, $options);
        $aujourdhui = now()->toDateString();

        $configuration = new Configuration();
        $configuration->idprospect = $client->idprospect;
        $configuration->idcentre = $idCentre;
        $configuration->idmodele = $motorisation->idmodele;
        $configuration->idmotorisation = $motorisation->idmotorisation;
        $configuration->datecreation = $aujourdhui;
        $configuration->periodelivraisonprevue = $motorisation->periodelivraisonprevue;
        $configuration->prixtotal = $prix;
        $configuration->save();

        DB::table('db_SAE.choisir')->insert($options->map(fn ($option) => [
            'idconfiguration' => $configuration->idconfiguration,
            'idoption' => $option->idoption,
        ])->all());

        // Le véhicule neuf est fabriqué pour le client
        $vehicule = new Vehicule();
        $vehicule->idcentre = $idCentre;
        $vehicule->idgarantie = DB::table('db_SAE.garantie')->where('libellegarantie', 'like', 'Garantie limitée du véhicule de base%')->value('idgarantie');
        $vehicule->idmotorisation = $motorisation->idmotorisation;
        $vehicule->idprospect = $client->idprospect;
        $vehicule->idstatutvehicule = DB::table('db_SAE.statutvehicule')->where('libellestatutvehicule', 'En production')->value('idstatutvehicule');
        $vehicule->kilometrage = 0;
        $vehicule->prixvehicule = $prix;
        $vehicule->save();

        DB::table('db_SAE.vehiculeneuf')->insert([
            'idvehicule' => $vehicule->idvehicule,
            'estdemonstration' => false,
        ]);

        $commande = new Commande();
        $commande->idadresse = $idAdresse;
        $commande->idprospect = $client->idprospect;
        $commande->idstatutcommande = DB::table('db_SAE.statutcommande')->where('libellestatutcommande', 'Acompte versé')->value('idstatutcommande');
        $commande->datecommande = $aujourdhui;
        $commande->montanttotal = $prix;
        $commande->save();

        $voiture = new CommandeVoiture();
        $voiture->idcommande = $commande->idcommande;
        $voiture->idcentre = $idCentre;
        $voiture->idvehicule = $vehicule->idvehicule;
        $voiture->idconfiguration = $configuration->idconfiguration;
        $voiture->taxeimmatriculation = 0; // véhicule électrique : exonéré dans la plupart des régions
        $voiture->prixvehicule = $prix;
        $voiture->primecee = 0;
        $voiture->periodelivraisonprevue = $motorisation->periodelivraisonprevue;
        $voiture->save();

        $paiement = new Paiement();
        $paiement->idcommande = $commande->idcommande;
        $paiement->idmodepaiement = DB::table('db_SAE.modepaiement')->where('libellemodepaiement', $modePaiement)->value('idmodepaiement');
        $paiement->idcarte = $idCarte;
        $paiement->montantpaiement = self::ACOMPTE;
        $paiement->datepaiement = $aujourdhui;
        $paiement->save();

        return $commande;
    }
}
