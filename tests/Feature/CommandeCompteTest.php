<?php

namespace Tests\Feature;

use App\Models\Adresse;
use App\Models\CarteBancaire;
use App\Models\Client;
use App\Models\Prospect;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// Création d'un compte (personnel ou business) par un visiteur depuis la page de commande.
// Vraie base, transaction annulée après chaque test : NE PAS utiliser RefreshDatabase.
class CommandeCompteTest extends TestCase
{
    use DatabaseTransactions;

    private const MDP = 'MotDePasse-Test1!';
    private const EMAIL = 'commande-test@example.com';
    private const ID = 900000004;
    private const CARTE = '4242 4242 4242 4242';

    // Identifiants fixes : sinon chaque test consomme des numéros des séquences de la base
    // (PostgreSQL ne les rend pas, même si la transaction est annulée)
    protected function setUp(): void
    {
        parent::setUp();
        $idAdresse = self::ID;
        Prospect::creating(function ($prospect) {
            $prospect->idprospect = self::ID;
        });
        Adresse::creating(function ($adresse) use (&$idAdresse) {
            $adresse->idadresse = $idAdresse++;
        });
        CarteBancaire::creating(function ($carte) {
            $carte->idcarte = self::ID;
        });

        // Une commande est commencée
        $this->post('/commande', ['idmotorisation' => DB::table('db_SAE.motorisation')->min('idmotorisation')]);
    }

    protected function tearDown(): void
    {
        Prospect::flushEventListeners();
        Adresse::flushEventListeners();
        CarteBancaire::flushEventListeners();
        parent::tearDown();
    }

    private function adresse(string $ligne1): array
    {
        return ['ligne1' => $ligne1, 'ligne2' => '', 'ville' => 'Annecy', 'codepostal' => '74000', 'departement' => 'Haute-Savoie', 'idpays' => 1];
    }

    private function commander(array $champs = [])
    {
        return $this->from('/commande')->post('/commande/compte', array_merge([
            'typecompte' => 'Personnel',
            'prenom' => 'Camille',
            'nom' => 'Test',
            'email' => self::EMAIL,
            'email_confirmation' => self::EMAIL,
            'password' => self::MDP,
            'password_confirmation' => self::MDP,
            'indicatif' => 'FR',
            'telephone' => '06 12 34 56 78',
            'livraison' => $this->adresse('1 rue de la Livraison'),
            'facturation' => $this->adresse('2 rue de la Facture'),
            'carte_titulaire' => 'Camille Test',
            'carte_numero' => self::CARTE,
            'carte_mois' => 12,
            'carte_annee' => date('Y') + 1,
            'carte_cvv' => '123',
        ], $champs));
    }

    public function test_le_formulaire_est_affiche_au_visiteur_seulement(): void
    {
        $this->get('/commande')->assertOk()
            ->assertSee('Saisir les détails du compte')->assertSee('Numéro TVA')
            ->assertSee('Carte bancaire')->assertSee('Informations de facturation')
            ->assertSee('Commander et payer');

        $this->actingAs(Client::firstOrFail())->get('/commande')->assertOk()
            ->assertDontSee('Saisir les détails du compte');
    }

    public function test_compte_personnel(): void
    {
        $this->commander(['email' => strtoupper(self::EMAIL), 'email_confirmation' => strtoupper(self::EMAIL)])
            ->assertRedirect('/commande')->assertSessionHas('message');

        $client = Client::findOrFail(self::ID);
        $this->assertAuthenticatedAs($client);
        $this->assertSame('Personnel', $client->typeCompte->libelletypecompte);
        $this->assertNull($client->business);
        $this->assertTrue(Hash::check(self::MDP, $client->mdphash));
        $this->assertSame(self::EMAIL, $client->prospect->email);
        $this->assertSame('+33 6 12 34 56 78', $client->prospect->numtel);

        // Deux adresses de type « Personnel » : livraison puis facturation
        $this->assertSame(['1 rue de la Livraison', '2 rue de la Facture'], $client->adresses->pluck('ligne1')->all());
        $this->assertSame(['Personnel'], $client->adresses->map(fn ($a) => $a->typeAdresse->libelletypeadresse)->unique()->all());

        // De la carte, seuls les 4 derniers chiffres sont enregistrés
        $carte = CarteBancaire::where('idprospect', self::ID)->sole();
        $this->assertSame(['Camille Test', '4242', 12, date('Y') + 1],
            [$carte->nomtitulaire, $carte->numerocb, $carte->moisexpiration, $carte->anneeexpiration]);

        // La commande commencée est toujours là, et le formulaire n'est plus affiché
        $this->get('/commande')->assertOk()->assertSee('Votre compte a été créé.')->assertDontSee('Commander et payer');
    }

    public function test_compte_business_avec_facturation_identique(): void
    {
        $this->commander([
            'typecompte' => 'Business', 'nomentreprise' => 'Test SARL', 'numerotva' => 'fr aa 123456789',
            'facturation_identique' => '1', 'facturation' => [],
        ])->assertRedirect('/commande')->assertSessionHasNoErrors();

        $client = Client::findOrFail(self::ID);
        $this->assertSame('Business', $client->typeCompte->libelletypecompte);
        $this->assertSame(['Test SARL', 'FRAA123456789'], [$client->business->nomentreprise, $client->business->numerotva]);
        $this->assertSame(['1 rue de la Livraison'], $client->adresses->pluck('ligne1')->all());
        $this->assertSame('Business', $client->adresses->first()->typeAdresse->libelletypeadresse);
    }

    public function test_champs_business_obligatoires_et_tva_unique(): void
    {
        $this->commander(['typecompte' => 'Business'])->assertSessionHasErrors(['nomentreprise', 'numerotva']);

        $tva = DB::table('db_SAE.clientbusiness')->value('numerotva');
        $this->commander(['typecompte' => 'Business', 'nomentreprise' => 'Test SARL', 'numerotva' => $tva])
            ->assertSessionHasErrors(['numerotva'])->assertSessionDoesntHaveErrors(['nomentreprise']);

        $this->assertGuest();
        $this->assertNull(Client::find(self::ID));
    }

    // La case « Identique » n'est proposée qu'aux comptes business
    public function test_un_compte_personnel_doit_donner_son_adresse_de_facturation(): void
    {
        $this->commander(['facturation_identique' => '1', 'facturation' => []])
            ->assertSessionHasErrors(['facturation.ligne1', 'facturation.ville', 'facturation.codepostal']);
    }

    public function test_erreurs_de_saisie(): void
    {
        $this->commander([
            'email_confirmation' => 'autre@example.com',
            'password' => 'court', 'password_confirmation' => 'court',
            'telephone' => 'abc',
            'livraison' => ['ligne1' => '', 'codepostal' => 'ABCDE', 'idpays' => 999],
            'carte_numero' => '4242 4242 4242 4241',
            'carte_cvv' => '12',
        ])->assertRedirect('/commande')->assertSessionHasErrors([
            'email', 'password', 'telephone', 'livraison.ligne1', 'livraison.codepostal', 'livraison.idpays',
            'livraison.ville', 'carte_numero', 'carte_cvv',
        ]);

        $this->assertGuest();
        $this->assertNull(Client::find(self::ID));
    }

    public function test_carte_expiree(): void
    {
        $this->commander(['carte_annee' => date('Y') - 1])->assertSessionHasErrors(['carte_annee']);

        if (date('n') > 1) {
            $this->commander(['carte_annee' => date('Y'), 'carte_mois' => date('n') - 1])->assertSessionHasErrors(['carte_mois']);
        }
    }

    // Après une erreur, le formulaire est rempli à nouveau, sauf le mot de passe et la carte
    public function test_le_numero_de_carte_et_le_cvv_ne_restent_pas_dans_la_session(): void
    {
        $this->commander(['prenom' => ''])->assertSessionHasErrors(['prenom']);

        $ancien = session()->getOldInput();
        $this->assertSame('Test', $ancien['nom']);
        foreach (['carte_numero', 'carte_cvv', 'password', 'password_confirmation'] as $champ) {
            $this->assertArrayNotHasKey($champ, $ancien);
        }
    }

    public function test_e_mail_deja_utilise_par_un_compte(): void
    {
        $email = Client::firstOrFail()->prospect->email;

        $this->commander(['email' => $email, 'email_confirmation' => $email])->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    // Un prospect (ex. demande d'essai) devient client : sa ligne est réutilisée
    public function test_un_prospect_existant_devient_client(): void
    {
        DB::table('db_SAE.prospect')->insert([
            'idprospect' => self::ID, 'nomprospect' => 'Ancien', 'prenomprospect' => 'Nom', 'email' => self::EMAIL,
        ]);

        $this->commander()->assertRedirect('/commande')->assertSessionHasNoErrors();

        $this->assertSame(1, Prospect::where('email', self::EMAIL)->count());
        $this->assertSame('Camille', Client::findOrFail(self::ID)->prospect->prenomprospect);
    }

    public function test_sans_commande_commencee_ou_deja_connecte(): void
    {
        $this->actingAs(Client::firstOrFail());
        $this->commander()->assertRedirect('/commande');
        $this->assertNull(Client::find(self::ID));

        auth()->logout();
        session()->forget('commande');
        $this->commander()->assertRedirect('/');
        $this->assertNull(Client::find(self::ID));
    }
}
