<?php

namespace Tests\Feature;

use App\Models\CarteBancaire;
use App\Models\Client;
use App\Models\Commande;
use App\Models\Configuration;
use App\Models\Paiement;
use App\Models\Vehicule;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

// Tâches 16 et 19 : paiement de l'acompte de 250 € par carte bancaire ou avec Stripe.
// Vraie base, transaction annulée après chaque test : NE PAS utiliser RefreshDatabase.
// Stripe n'est jamais appelé pour de vrai : Http::fake simule ses réponses.
class AcompteTest extends TestCase
{
    use DatabaseTransactions;

    private const ID = 900000020;
    private const ID_AUTRE = 900000021;
    private const CARTE = '4242 4242 4242 4242';
    private const STRIPE = 'cs_test_acompte';

    private int $idMotorisation;

    // Identifiants fixes : sinon chaque test consomme des numéros des séquences de la base
    // (PostgreSQL ne les rend pas, même si la transaction est annulée)
    protected function setUp(): void
    {
        parent::setUp();
        foreach ([Configuration::class => 'idconfiguration', Vehicule::class => 'idvehicule', Commande::class => 'idcommande',
                  Paiement::class => 'idpaiement', CarteBancaire::class => 'idcarte'] as $modele => $cle) {
            $modele::creating(function ($ligne) use ($cle) {
                $ligne->$cle = self::ID + 50;
            });
        }
        config(['services.stripe.secret' => 'sk_test_faux']);

        $this->idMotorisation = DB::table('db_SAE.motorisation')->min('idmotorisation');
    }

    protected function tearDown(): void
    {
        foreach ([Configuration::class, Vehicule::class, Commande::class, Paiement::class, CarteBancaire::class] as $modele) {
            $modele::flushEventListeners();
        }
        parent::tearDown();
    }

    // Client avec une adresse et une carte enregistrée (type 1 = Personnel, 2 = Business)
    private function creerClient(int $id = self::ID, int $type = 1): Client
    {
        DB::table('db_SAE.prospect')->insert([
            'idprospect' => $id, 'nomprospect' => 'Test', 'prenomprospect' => 'Camille',
            'email' => "acompte-$id@example.com", 'numtel' => '0600000000',
        ]);
        DB::table('db_SAE.client')->insert([
            'idprospect' => $id, 'idtypecompte' => $type, 'mdphash' => Hash::make('MotDePasse-Test1!'), 'auth2fa' => false,
        ]);
        DB::table('db_SAE.adresse')->insert([
            'idadresse' => $id, 'idpays' => 1, 'idtypeadresse' => 1, 'ligne1' => '1 rue du Test',
            'codepostal' => '74000', 'ville' => 'Annecy', 'departement' => 'Haute-Savoie',
        ]);
        DB::table('db_SAE.habiter')->insert(['idprospect' => $id, 'idadresse' => $id]);
        DB::table('db_SAE.cartebancaire')->insert([
            'idcarte' => $id, 'idprospect' => $id, 'nomtitulaire' => 'Camille Test', 'numerocb' => '4242',
            'moisexpiration' => 12, 'anneeexpiration' => date('Y') + 1,
        ]);

        return Client::findOrFail($id);
    }

    // Le client a configuré un véhicule (le bouton « Commander » du configurateur)
    private function commencerCommande(): void
    {
        $this->post('/commande', ['idmotorisation' => $this->idMotorisation]);
    }

    private function payer(array $champs = [])
    {
        return $this->from('/commande')->post('/commande/acompte', array_merge([
            'idcentre' => 1,
            'idadresse' => self::ID,
            'mode' => 'carte',
            'carte' => (string) self::ID,
            'carte_cvv' => '123',
        ], $champs));
    }

    private function nombreDeCommandes(int $id = self::ID): int
    {
        return DB::table('db_SAE.commande')->where('idprospect', $id)->count();
    }

    // Réponse de Stripe pour un paiement (payé ou non)
    private function simulerStripe(string $statut = 'paid', int $montant = 25000, ?string $client = null): void
    {
        $client ??= (string) self::ID;
        Http::fake([
            'api.stripe.com/v1/checkout/sessions' => Http::response(['id' => self::STRIPE, 'url' => 'https://checkout.stripe.com/c/pay/' . self::STRIPE]),
            'api.stripe.com/v1/checkout/sessions/*' => Http::response([
                'id' => self::STRIPE, 'payment_status' => $statut, 'amount_total' => $montant,
                'currency' => 'eur', 'client_reference_id' => $client,
            ]),
        ]);
    }

    public function test_le_formulaire_de_paiement_est_affiche_au_client_connecte_seulement(): void
    {
        $this->commencerCommande();
        $this->get('/commande')->assertOk()->assertDontSee("Payer l'acompte de 250 €", false);

        $this->actingAs($this->creerClient());
        $this->get('/commande')->assertOk()
            ->assertSee("Payer l'acompte de 250 €", false)
            ->assertSee('Carte •••• 4242', false)
            ->assertSee('Centre Tesla Annecy')
            ->assertSee('value="stripe"', false);
    }

    public function test_pas_de_stripe_pour_un_compte_business(): void
    {
        $this->actingAs($this->creerClient(self::ID, 2));
        $this->commencerCommande();

        $this->get('/commande')->assertOk()->assertDontSee('value="stripe"', false);

        Http::fake();
        $this->payer(['mode' => 'stripe'])->assertSessionHasErrors('mode');
        Http::assertNothingSent();
        $this->assertSame(0, $this->nombreDeCommandes());
    }

    public function test_payer_avec_une_carte_enregistree(): void
    {
        $this->actingAs($this->creerClient());
        $this->commencerCommande();

        $reponse = $this->payer();

        $commande = DB::table('db_SAE.commande')->where('idprospect', self::ID)->first();
        $this->assertNotNull($commande);
        $reponse->assertRedirect('/commande/confirmation/' . $commande->idcommande);

        // Commande, véhicule, configuration et paiement de l'acompte
        $this->assertSame('Acompte versé', DB::table('db_SAE.statutcommande')->where('idstatutcommande', $commande->idstatutcommande)->value('libellestatutcommande'));
        $this->assertSame(self::ID, $commande->idadresse);
        $voiture = DB::table('db_SAE.commandevoiture')->where('idcommande', $commande->idcommande)->first();
        $this->assertSame(1, $voiture->idcentre);
        $vehicule = DB::table('db_SAE.vehicule')->where('idvehicule', $voiture->idvehicule)->first();
        $this->assertSame(self::ID, $vehicule->idprospect);
        $this->assertSame($this->idMotorisation, $vehicule->idmotorisation);
        $this->assertSame(0, $vehicule->kilometrage);
        $this->assertTrue(DB::table('db_SAE.vehiculeneuf')->where('idvehicule', $vehicule->idvehicule)->exists());
        $this->assertEquals($commande->montanttotal, $voiture->prixvehicule);
        $this->assertTrue(DB::table('db_SAE.configuration')->where('idconfiguration', $voiture->idconfiguration)->where('idprospect', self::ID)->exists());
        // Les options obligatoires (peinture, jantes...) de la configuration sont enregistrées
        $this->assertGreaterThan(0, DB::table('db_SAE.choisir')->where('idconfiguration', $voiture->idconfiguration)->count());

        $paiement = DB::table('db_SAE.paiement')->where('idcommande', $commande->idcommande)->first();
        $this->assertEquals(250, $paiement->montantpaiement);
        $this->assertSame(self::ID, $paiement->idcarte);
        $this->assertSame('Carte bancaire', DB::table('db_SAE.modepaiement')->where('idmodepaiement', $paiement->idmodepaiement)->value('libellemodepaiement'));

        // Le véhicule n'est plus dans le panier ; la commande apparaît dans le compte
        $this->assertNull(session('commande.idmotorisation'));
        $this->get('/commande/confirmation/' . $commande->idcommande)->assertOk()->assertSee('Merci pour votre commande');
        $this->get('/compte/commandes')->assertOk()->assertSee('Commande n° ' . $commande->idcommande);
    }

    public function test_payer_avec_une_nouvelle_carte(): void
    {
        $this->actingAs($this->creerClient());
        $this->commencerCommande();

        $this->payer([
            'carte' => 'nouvelle', 'carte_titulaire' => 'Camille Test', 'carte_numero' => '5555 5555 5555 4444',
            'carte_mois' => 6, 'carte_annee' => date('Y') + 2, 'carte_cvv' => '321',
        ])->assertSessionHasNoErrors();

        // Seuls les 4 derniers chiffres sont gardés, et le CVV nulle part
        $carte = DB::table('db_SAE.cartebancaire')->where('idprospect', self::ID)->where('numerocb', '4444')->first();
        $this->assertNotNull($carte);
        $this->assertSame($carte->idcarte, DB::table('db_SAE.paiement')->where('idcommande', DB::table('db_SAE.commande')->where('idprospect', self::ID)->value('idcommande'))->value('idcarte'));
        $this->assertNull(session('carte_numero'));
        $this->assertNull(session('carte_cvv'));
    }

    public function test_erreurs_de_saisie(): void
    {
        $client = $this->creerClient();
        $this->creerClient(self::ID_AUTRE);
        $this->actingAs($client);
        $this->commencerCommande();

        $this->payer(['carte_cvv' => ''])->assertSessionHasErrors('carte_cvv');
        $this->payer(['carte_cvv' => '12a'])->assertSessionHasErrors('carte_cvv');
        $this->payer(['idcentre' => 999999])->assertSessionHasErrors('idcentre');
        // Adresse et carte d'un autre client
        $this->payer(['idadresse' => self::ID_AUTRE])->assertSessionHasErrors('idadresse');
        $this->payer(['carte' => (string) self::ID_AUTRE])->assertSessionHasErrors('carte');
        // Nouvelle carte : numéro faux (Luhn), carte expirée, champs manquants
        $nouvelle = ['carte' => 'nouvelle', 'carte_titulaire' => 'Camille Test', 'carte_numero' => '4242 4242 4242 4241', 'carte_mois' => 12, 'carte_annee' => date('Y') + 1];
        $this->payer($nouvelle)->assertSessionHasErrors('carte_numero');
        if ((int) date('n') > 1) {
            $this->payer(array_merge($nouvelle, ['carte_numero' => self::CARTE, 'carte_mois' => 1, 'carte_annee' => date('Y')]))
                ->assertSessionHasErrors(['carte_mois' => 'La carte est expirée.']);
        }
        $this->payer(['carte' => 'nouvelle'])->assertSessionHasErrors(['carte_titulaire', 'carte_numero']);

        $this->assertSame(0, $this->nombreDeCommandes());
        $this->assertNotNull(session('commande.idmotorisation'));

        // L'erreur est rappelée en haut du formulaire de paiement
        $this->payer(['carte_cvv' => '']);
        $this->get('/commande')->assertSee('id="acompte-erreurs"', false)->assertSee("Le paiement n'a pas été effectué", false);
    }

    public function test_une_carte_expiree_ne_peut_pas_servir(): void
    {
        $this->actingAs($this->creerClient());
        DB::table('db_SAE.cartebancaire')->where('idcarte', self::ID)->update(['anneeexpiration' => date('Y') - 1]);
        $this->commencerCommande();

        $this->get('/commande')->assertDontSee('Carte •••• 4242', false);
        $this->payer()->assertSessionHasErrors('carte');
        $this->assertSame(0, $this->nombreDeCommandes());
    }

    public function test_sans_commande_commencee_ou_sans_etre_connecte(): void
    {
        // Visiteur : renvoyé vers la connexion
        $this->post('/commande/acompte')->assertRedirect('/login');

        // Client sans véhicule configuré : retour à l'accueil, rien n'est créé
        $this->actingAs($this->creerClient());
        $this->payer()->assertRedirect('/');
        $this->assertSame(0, $this->nombreDeCommandes());
    }

    public function test_la_confirmation_d_un_autre_client_est_introuvable(): void
    {
        $this->actingAs($this->creerClient());
        $this->commencerCommande();
        $this->payer();
        $idCommande = DB::table('db_SAE.commande')->where('idprospect', self::ID)->value('idcommande');

        $this->actingAs($this->creerClient(self::ID_AUTRE));
        $this->get('/commande/confirmation/' . $idCommande)->assertNotFound();
    }

    public function test_payer_avec_stripe(): void
    {
        $this->actingAs($this->creerClient());
        $this->commencerCommande();
        $this->simulerStripe();

        // 1. Le client est envoyé sur la page de paiement Stripe
        $this->payer(['mode' => 'stripe', 'carte' => null, 'carte_cvv' => null, 'idcentre' => 3])
            ->assertRedirect('https://checkout.stripe.com/c/pay/' . self::STRIPE);
        Http::assertSent(fn ($requete) => $requete->url() === 'https://api.stripe.com/v1/checkout/sessions'
            && $requete['line_items'][0]['price_data']['unit_amount'] === 25000
            && $requete['client_reference_id'] === (string) self::ID);
        $this->assertSame(0, $this->nombreDeCommandes());

        // 2. Retour de Stripe : le paiement est vérifié, la commande est enregistrée
        $this->get('/commande/acompte/stripe?session_id=' . self::STRIPE)->assertRedirectContains('/commande/confirmation/');
        $commande = DB::table('db_SAE.commande')->where('idprospect', self::ID)->first();
        $this->assertSame(3, DB::table('db_SAE.commandevoiture')->where('idcommande', $commande->idcommande)->value('idcentre'));
        $paiement = DB::table('db_SAE.paiement')->where('idcommande', $commande->idcommande)->first();
        $this->assertNull($paiement->idcarte);
        $this->assertSame('Stripe', DB::table('db_SAE.modepaiement')->where('idmodepaiement', $paiement->idmodepaiement)->value('libellemodepaiement'));

        // 3. Page rechargée : pas de deuxième commande
        $this->get('/commande/acompte/stripe?session_id=' . self::STRIPE)->assertRedirect('/commande');
        $this->assertSame(1, $this->nombreDeCommandes());
    }

    public function test_un_paiement_stripe_non_paye_ou_inconnu_ne_cree_rien(): void
    {
        $this->actingAs($this->creerClient());
        $this->commencerCommande();

        // Paiement pas terminé chez Stripe
        $this->simulerStripe('unpaid');
        $this->payer(['mode' => 'stripe']);
        $this->get('/commande/acompte/stripe?session_id=' . self::STRIPE)->assertRedirect('/commande')->assertSessionHasErrors('mode');

        // Mauvais montant, ou paiement d'un autre client
        foreach ([[1000, (string) self::ID], [25000, (string) self::ID_AUTRE]] as [$montant, $client]) {
            Http::swap(new \Illuminate\Http\Client\Factory());
            $this->simulerStripe('paid', $montant, $client);
            $this->payer(['mode' => 'stripe']);
            $this->get('/commande/acompte/stripe?session_id=' . self::STRIPE)->assertSessionHasErrors('mode');
        }

        // Identifiant de paiement qui n'est pas celui attendu
        $this->payer(['mode' => 'stripe']);
        $this->get('/commande/acompte/stripe?session_id=cs_test_autre')->assertSessionHasErrors('mode');

        $this->assertSame(0, $this->nombreDeCommandes());
        $this->assertNotNull(session('commande.idmotorisation'));
    }

    public function test_stripe_indisponible(): void
    {
        config(['services.stripe.secret' => null]);
        $this->actingAs($this->creerClient());
        $this->commencerCommande();
        Http::fake();

        $this->payer(['mode' => 'stripe'])->assertSessionHasErrors('mode');
        Http::assertNothingSent();

        // Stripe répond par une erreur
        config(['services.stripe.secret' => 'sk_test_faux']);
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['api.stripe.com/*' => Http::response(['error' => ['message' => 'Invalid API Key']], 401)]);
        $this->payer(['mode' => 'stripe'])->assertSessionHasErrors('mode');
        $this->assertSame(0, $this->nombreDeCommandes());
    }
}
