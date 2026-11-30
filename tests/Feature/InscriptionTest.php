<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Prospect;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// US 7 (création d'un compte personnel) et US 10 (informations du compte).
// Vraie base, transaction annulée après chaque test : NE PAS utiliser RefreshDatabase.
class InscriptionTest extends TestCase
{
    use DatabaseTransactions;

    private const MDP = 'MotDePasse-Test1!';
    private const EMAIL = 'inscription-test@example.com';
    private const ID = 900000003;

    // Un nouveau prospect reçoit un identifiant fixe : sinon chaque test consomme un numéro
    // de la séquence de la base (PostgreSQL ne le rend pas, même si la transaction est annulée)
    protected function setUp(): void
    {
        parent::setUp();
        Prospect::creating(function ($prospect) {
            $prospect->idprospect = self::ID;
        });
    }

    protected function tearDown(): void
    {
        Prospect::flushEventListeners();
        Client::flushEventListeners();
        parent::tearDown();
    }

    private function inscrire(array $champs = [])
    {
        return $this->from('/register')->post('/register', array_merge([
            'first_name' => 'Camille',
            'last_name' => 'Test',
            'email' => self::EMAIL,
            'password' => self::MDP,
            'password_confirmation' => self::MDP,
        ], $champs));
    }

    private function creerProspect(): void
    {
        DB::table('db_SAE.prospect')->insert([
            'idprospect' => self::ID, 'nomprospect' => 'Ancien', 'prenomprospect' => 'Nom',
            'email' => self::EMAIL, 'numtel' => '0600000000',
        ]);
    }

    private function creerClient(): Client
    {
        $this->creerProspect();
        DB::table('db_SAE.client')->insert([
            'idprospect' => self::ID, 'idtypecompte' => 1, 'mdphash' => Hash::make(self::MDP), 'auth2fa' => true,
        ]);

        return Client::findOrFail(self::ID);
    }

    public function test_la_page_s_affiche_sans_etape_de_code(): void
    {
        $this->get('/register')->assertOk()->assertSee('Étape 2 sur 2')->assertSee('js/auth.js');
        $this->get('/register/verification')->assertNotFound();
    }

    public function test_creation_puis_reconnexion(): void
    {
        $this->inscrire(['email' => strtoupper(self::EMAIL)])->assertRedirect('/compte');

        $client = Client::find(Prospect::where('email', self::EMAIL)->value('idprospect'));
        $this->assertAuthenticatedAs($client);
        $this->assertSame('Personnel', $client->typeCompte->libelletypecompte);
        $this->assertTrue(Hash::check(self::MDP, $client->mdphash));

        $this->post('/logout');
        $this->post('/login', ['email' => self::EMAIL, 'password' => self::MDP])->assertRedirect('/compte');
    }

    public function test_un_prospect_existant_devient_client(): void
    {
        $this->creerProspect();
        $this->inscrire()->assertRedirect('/compte');

        $this->assertSame(self::ID, auth()->id());
        $this->assertSame('0600000000', Prospect::find(self::ID)->numtel);
        $this->assertSame('Test', Prospect::find(self::ID)->nomprospect);
    }

    public function test_email_deja_utilise(): void
    {
        $this->creerClient();
        $this->inscrire()->assertSessionHasErrors('email');
    }

    public function test_champs_invalides(): void
    {
        foreach (['first_name' => '', 'last_name' => str_repeat('a', 51), 'email' => 'faux', 'password' => 'court1!'] as $champ => $valeur) {
            $this->inscrire([$champ => $valeur])->assertSessionHasErrors($champ);
        }
        $this->inscrire(['password' => 'SansChiffre!', 'password_confirmation' => 'SansChiffre!'])->assertSessionHasErrors('password');
        $this->inscrire(['password_confirmation' => 'autre'])->assertSessionHasErrors('password');
        $this->inscrire(['email' => ['tableau']])->assertSessionHasErrors('email');
        // 8 octets mais seulement 5 caractères
        $this->inscrire(['password' => 'ééé1a', 'password_confirmation' => 'ééé1a'])->assertSessionHasErrors('password');
        $this->assertNull(Prospect::where('email', self::EMAIL)->first());
        $this->assertGuest();
    }

    // Même e-mail créé par une autre requête juste après la vérification (double clic)
    public function test_double_envoi_simultane(): void
    {
        // Le prospect existe déjà : pas de séquence consommée. Au moment d'écrire le client, on en insère un autre avant.
        $this->creerProspect();
        Client::creating(function () {
            DB::table('db_SAE.client')->insert([
                'idprospect' => self::ID, 'idtypecompte' => 1, 'mdphash' => 'x', 'auth2fa' => false,
            ]);
        });

        $this->inscrire()->assertRedirect('/register')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_retour_a_la_commande_commencee(): void
    {
        $this->creerProspect();
        $this->post('/commande', ['idmotorisation' => DB::table('db_SAE.motorisation')->min('idmotorisation')]);
        $this->inscrire()->assertRedirect('/commande');
    }

    public function test_le_compte_affiche_les_informations(): void
    {
        $client = $this->creerClient();
        $this->actingAs($client)->get('/compte')->assertOk()
            ->assertSee([self::EMAIL, '0600000000', 'Personnel', 'Activée', 'Aucune adresse enregistrée.'])
            ->assertDontSee($client->mdphash);

        $adresse = DB::table('db_SAE.adresse')->first();
        DB::table('db_SAE.habiter')->insert(['idprospect' => self::ID, 'idadresse' => $adresse->idadresse]);
        $this->actingAs($client->fresh())->get('/compte')->assertOk()->assertSee([$adresse->ligne1, $adresse->codepostal, $adresse->ville]);
    }

    public function test_un_client_connecte_ne_peut_pas_creer_de_compte(): void
    {
        $this->actingAs($this->creerClient())->get('/register')->assertRedirect('/compte');
    }
}
