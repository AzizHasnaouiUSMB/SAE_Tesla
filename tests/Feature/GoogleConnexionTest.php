<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

// Tâche 20 : connexion à un compte client (personnel ou business) avec un compte Google.
// Vraie base, transaction annulée après chaque test : NE PAS utiliser RefreshDatabase.
// Google n'est jamais appelé pour de vrai : Http::fake simule ses réponses.
class GoogleConnexionTest extends TestCase
{
    use DatabaseTransactions;

    private const ID = 900000030;
    private const EMAIL = 'google-test@example.com';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.client_id' => 'id-test', 'services.google.client_secret' => 'secret-test']);
    }

    private function creerClient(int $type = 1): void
    {
        DB::table('db_SAE.prospect')->insert([
            'idprospect' => self::ID, 'nomprospect' => 'Test', 'prenomprospect' => 'Camille', 'email' => self::EMAIL, 'numtel' => null,
        ]);
        DB::table('db_SAE.client')->insert([
            'idprospect' => self::ID, 'idtypecompte' => $type, 'mdphash' => Hash::make('MotDePasse-Test1!'), 'auth2fa' => false,
        ]);
    }

    // Réponses de Google : le jeton, puis le profil du compte Google
    private function simulerGoogle(string $email = self::EMAIL, bool $verifie = true): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'jeton-test', 'token_type' => 'Bearer']),
            'openidconnect.googleapis.com/v1/userinfo' => Http::response(['email' => $email, 'email_verified' => $verifie]),
        ]);
    }

    // Le visiteur clique sur « Continuer avec Google », puis Google le renvoie sur le site
    private function seConnecterAvecGoogle(array $retour = [])
    {
        $this->get('/auth/google');

        return $this->get('/auth/google/retour?' . http_build_query(array_merge([
            'state' => session('google.state'), 'code' => 'code-test',
        ], $retour)));
    }

    public function test_le_bouton_google_est_sur_la_page_de_connexion(): void
    {
        $this->get('/login')->assertOk()->assertSee('Continuer avec Google')->assertSee(route('auth.google'), false);
    }

    public function test_le_bouton_envoie_vers_google(): void
    {
        $reponse = $this->get('/auth/google');

        $url = $reponse->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $parametres);
        $this->assertSame('id-test', $parametres['client_id']);
        $this->assertSame(route('auth.google.retour'), $parametres['redirect_uri']);
        $this->assertSame(session('google.state'), $parametres['state']);
        $this->assertSame(40, strlen($parametres['state']));
    }

    public function test_connexion_compte_personnel_et_business(): void
    {
        foreach ([1, 2] as $type) {
            $this->creerClient($type);
            $this->simulerGoogle();

            $this->seConnecterAvecGoogle()->assertRedirect('/compte');
            $this->assertAuthenticated();
            $this->assertSame(self::ID, auth()->id());

            // Le code de Google est bien échangé avec nos identifiants
            Http::assertSent(fn ($requete) => $requete->url() === 'https://oauth2.googleapis.com/token'
                && $requete['code'] === 'code-test' && $requete['client_secret'] === 'secret-test');

            $this->post('/logout');
            DB::table('db_SAE.client')->where('idprospect', self::ID)->delete();
            DB::table('db_SAE.prospect')->where('idprospect', self::ID)->delete();
            Http::swap(new \Illuminate\Http\Client\Factory());
        }
    }

    public function test_l_email_google_est_insensible_a_la_casse(): void
    {
        $this->creerClient();
        $this->simulerGoogle('Google-Test@Example.com');

        $this->seConnecterAvecGoogle()->assertRedirect('/compte');
        $this->assertAuthenticated();
    }

    public function test_retour_a_la_commande_commencee(): void
    {
        $this->creerClient();
        $this->simulerGoogle();
        $this->post('/commande', ['idmotorisation' => DB::table('db_SAE.motorisation')->min('idmotorisation')]);

        $this->seConnecterAvecGoogle()->assertRedirect('/commande');
    }

    public function test_aucun_compte_avec_cet_email(): void
    {
        $this->simulerGoogle('inconnu-google@example.com');

        $this->seConnecterAvecGoogle()->assertRedirect('/login')->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_un_prospect_sans_compte_client_ne_peut_pas_se_connecter(): void
    {
        DB::table('db_SAE.prospect')->insert([
            'idprospect' => self::ID, 'nomprospect' => 'Test', 'prenomprospect' => 'Camille', 'email' => self::EMAIL, 'numtel' => null,
        ]);
        $this->simulerGoogle();

        $this->seConnecterAvecGoogle()->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_email_google_non_verifie(): void
    {
        $this->creerClient();
        $this->simulerGoogle(self::EMAIL, false);

        $this->seConnecterAvecGoogle()->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_state_faux_ou_absent(): void
    {
        $this->creerClient();
        $this->simulerGoogle();

        $this->seConnecterAvecGoogle(['state' => 'faux'])->assertSessionHasErrors('google');
        // Retour de Google sans être passé par le bouton
        $this->get('/auth/google/retour?state=x&code=code-test')->assertSessionHasErrors('google');
        // Le state ne sert qu'une fois
        $this->get('/auth/google');
        $state = session('google.state');
        $this->get('/auth/google/retour?error=access_denied&state=' . $state);
        $this->get('/auth/google/retour?code=code-test&state=' . $state)->assertSessionHasErrors('google');

        Http::assertNothingSent();
        $this->assertGuest();
    }

    public function test_connexion_annulee_ou_refusee_par_google(): void
    {
        $this->creerClient();

        Http::fake();
        $this->seConnecterAvecGoogle(['error' => 'access_denied', 'code' => null])->assertSessionHasErrors('google');
        Http::assertNothingSent();

        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400)]);
        $this->seConnecterAvecGoogle()->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_google_non_configure(): void
    {
        config(['services.google.client_id' => null]);

        $this->get('/auth/google')->assertRedirect('/login')->assertSessionHasErrors('google');
    }

    public function test_un_client_deja_connecte_est_renvoye_vers_son_compte(): void
    {
        $this->creerClient();
        $this->actingAs(\App\Models\Client::findOrFail(self::ID));

        $this->get('/auth/google')->assertRedirect('/compte');
    }
}
