<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// US 8 : connexion par login et password (compte personnel ou business)
//
// Les tests tournent sur la vraie base : chaque test est dans une transaction annulée à la fin.
// NE PAS utiliser RefreshDatabase ici, il supprimerait les tables.
class ConnexionTest extends TestCase
{
    use DatabaseTransactions;

    private const MDP = 'MotDePasse-Test1!';

    // Identifiants fixes, pour ne pas consommer la séquence de prospect
    private const ID_PERSO = 900000001;
    private const ID_BUSINESS = 900000002;

    private function creerClient(int $id, string $type, ?string $hash = null): Client
    {
        DB::table('db_SAE.prospect')->insert([
            'idprospect' => $id,
            'nomprospect' => 'Test',
            'prenomprospect' => 'Camille',
            'email' => "test-$id@example.com",
        ]);
        DB::table('db_SAE.client')->insert([
            'idprospect' => $id,
            'idtypecompte' => DB::table('db_SAE.typecompte')->where('libelletypecompte', $type)->value('idtypecompte'),
            'mdphash' => $hash ?? Hash::make(self::MDP),
            'auth2fa' => false,
        ]);

        return Client::findOrFail($id);
    }

    private function creerPerso(): Client
    {
        return $this->creerClient(self::ID_PERSO, 'Personnel');
    }

    private function seConnecter(string $email, string $mdp = self::MDP)
    {
        return $this->from('/login')->post('/login', ['email' => $email, 'password' => $mdp]);
    }

    public function test_la_page_de_connexion_s_affiche(): void
    {
        $this->get('/login')->assertOk()->assertSee('Se connecter');
    }

    public function test_connexion_compte_personnel(): void
    {
        $client = $this->creerPerso();

        $this->seConnecter($client->prospect->email)->assertRedirect('/compte');

        $this->assertAuthenticatedAs($client);
        $this->get('/compte')->assertOk()->assertSee('Personnel')->assertDontSee('Entreprise');
    }

    public function test_connexion_compte_business(): void
    {
        $client = $this->creerClient(self::ID_BUSINESS, 'Business');
        DB::table('db_SAE.clientbusiness')->insert([
            'idprospect' => $client->idprospect,
            'nomentreprise' => 'Entreprise Test',
            'numerotva' => 'TEST900000002',
        ]);

        $this->seConnecter($client->prospect->email)->assertRedirect('/compte');

        $this->assertAuthenticatedAs($client);
        $this->get('/compte')->assertOk()->assertSee('Business')->assertSee('Entreprise Test');
    }

    // Les hash déjà en base commencent par $2b$ (PHP génère du $2y$)
    public function test_connexion_avec_un_hash_2b(): void
    {
        $hash = '$2b$' . substr(Hash::make(self::MDP), 4);
        $client = $this->creerClient(self::ID_PERSO, 'Personnel', $hash);

        $this->seConnecter($client->prospect->email);

        $this->assertAuthenticatedAs($client);
    }

    public function test_l_email_est_insensible_a_la_casse(): void
    {
        $client = $this->creerPerso();

        $this->seConnecter(strtoupper($client->prospect->email));

        $this->assertAuthenticatedAs($client);
    }

    public function test_mauvais_mot_de_passe_et_email_inconnu_donnent_le_meme_message(): void
    {
        $client = $this->creerPerso();

        foreach ([$client->prospect->email, 'inconnu@example.com'] as $email) {
            $this->seConnecter($email, 'mauvais')
                ->assertRedirect('/login')
                ->assertSessionHasErrors(['email' => 'Identifiants incorrects.']);
            $this->assertGuest();
        }
    }

    public function test_un_prospect_sans_compte_client_ne_peut_pas_se_connecter(): void
    {
        $client = $this->creerPerso();
        $email = $client->prospect->email;
        $client->delete();

        $this->seConnecter($email)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_champs_vides(): void
    {
        $this->seConnecter('', '')->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_injection_sql_refusee(): void
    {
        $this->seConnecter("x'or'1'='1@example.com", "' OR '1'='1")->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_blocage_apres_5_echecs(): void
    {
        $client = $this->creerPerso();
        for ($i = 0; $i < 5; $i++) {
            $this->seConnecter($client->prospect->email, 'mauvais');
        }

        // Même avec le bon mot de passe, la 6e tentative est bloquée
        $reponse = $this->seConnecter($client->prospect->email);

        $reponse->assertSessionHasErrors('email');
        $this->assertStringContainsString('Trop de tentatives', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_retour_a_la_commande_commencee(): void
    {
        $client = $this->creerPerso();
        $idMotorisation = DB::table('db_SAE.motorisation')->min('idmotorisation');
        $this->post('/commande', ['idmotorisation' => $idMotorisation]);

        $this->seConnecter($client->prospect->email)->assertRedirect('/commande');
        $this->get('/commande')->assertOk()->assertSee('Récapitulatif');
    }

    public function test_compte_reserve_aux_clients_connectes_puis_retour_apres_connexion(): void
    {
        $client = $this->creerPerso();
        $this->get('/compte')->assertRedirect('/login');

        $this->seConnecter($client->prospect->email)->assertRedirect('/compte');
    }

    public function test_un_client_connecte_est_renvoye_de_login_vers_son_compte(): void
    {
        $this->actingAs($this->creerPerso())->get('/login')->assertRedirect('/compte');
    }

    public function test_deconnexion(): void
    {
        $this->actingAs($this->creerPerso())->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }
}
