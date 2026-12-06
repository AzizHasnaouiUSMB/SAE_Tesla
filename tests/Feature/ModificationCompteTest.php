<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// US 14 : modifier les informations de son compte (profil et adresses).
// Vraie base, transaction annulée après chaque test : NE PAS utiliser RefreshDatabase.
class ModificationCompteTest extends TestCase
{
    use DatabaseTransactions;

    private const MDP = 'MotDePasse-Test1!';
    private const ID = 900000010;
    private const ID_AUTRE = 900000011;

    private function creerClient(int $id = self::ID, int $type = 1): Client
    {
        DB::table('db_SAE.prospect')->insert([
            'idprospect' => $id, 'nomprospect' => 'Test', 'prenomprospect' => 'Camille',
            'email' => "modif-$id@example.com", 'numtel' => '0600000000',
        ]);
        DB::table('db_SAE.client')->insert([
            'idprospect' => $id, 'idtypecompte' => $type, 'mdphash' => Hash::make(self::MDP), 'auth2fa' => false,
        ]);
        DB::table('db_SAE.adresse')->insert([
            'idadresse' => $id, 'idpays' => 1, 'idtypeadresse' => 1, 'ligne1' => '1 rue Ancienne',
            'codepostal' => '74000', 'ville' => 'Annecy', 'departement' => 'Haute-Savoie',
        ]);
        DB::table('db_SAE.habiter')->insert(['idprospect' => $id, 'idadresse' => $id]);

        return Client::findOrFail($id);
    }

    private function profil(array $champs = []): array
    {
        return array_merge([
            'email' => 'modif-' . self::ID . '@example.com', 'telephone' => '0600000000',
        ], $champs);
    }

    private function adresse(array $champs = []): array
    {
        return array_merge([
            'ligne1' => '2 rue Nouvelle', 'ligne2' => null, 'codepostal' => '69003',
            'ville' => 'Lyon', 'departement' => 'Rhône', 'idpays' => 1,
        ], $champs);
    }

    private function ligneAdresse(int $id)
    {
        return DB::table('db_SAE.adresse')->where('idadresse', $id)->first();
    }

    public function test_pages_reservees_aux_clients_connectes(): void
    {
        foreach (['/compte/profil', '/compte/adresses/ajouter', '/compte/adresses/' . self::ID] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->put('/compte/profil', $this->profil())->assertRedirect('/login');
        $this->put('/compte/adresses/10', $this->adresse())->assertRedirect('/login');
        $this->post('/compte/adresses', $this->adresse())->assertRedirect('/login');
    }

    public function test_les_formulaires_sont_preremplis(): void
    {
        $this->actingAs($this->creerClient());

        $this->get('/compte')->assertOk()->assertSee('Modifier le profil')->assertSee('Modifier cette adresse');
        $this->get('/compte/profil')->assertOk()->assertSee('modif-' . self::ID . '@example.com');
        $this->get('/compte/adresses/' . self::ID)->assertOk()->assertSee('1 rue Ancienne');
        $this->get('/compte/adresses/ajouter')->assertOk()->assertSee('Luxembourg');
    }

    public function test_modifier_le_telephone_sans_mot_de_passe(): void
    {
        $this->actingAs($this->creerClient())
            ->put('/compte/profil', $this->profil(['telephone' => '']))
            ->assertRedirect('/compte')->assertSessionHasNoErrors();

        $this->assertNull(DB::table('db_SAE.prospect')->where('idprospect', self::ID)->value('numtel'));
        $this->get('/compte')->assertSee('Votre profil a été mis à jour.')->assertSee('Non renseigné');
    }

    public function test_le_prenom_et_le_nom_ne_sont_pas_modifiables(): void
    {
        $this->actingAs($this->creerClient());

        // Le formulaire les affiche sans champ de saisie
        $this->get('/compte/profil')->assertSee('Camille')->assertDontSee('name="prenom"', false)->assertDontSee('name="nom"', false);

        // Même envoyés à la main, ils sont ignorés
        $this->put('/compte/profil', $this->profil(['prenom' => 'Alex', 'nom' => 'Nouveau', 'telephone' => '0700000000']))
            ->assertRedirect('/compte')->assertSessionHasNoErrors();

        $ligne = DB::table('db_SAE.prospect')->where('idprospect', self::ID)->first();
        $this->assertSame(['Camille', 'Test', '0700000000'], [$ligne->prenomprospect, $ligne->nomprospect, $ligne->numtel]);
    }

    public function test_changer_d_email_puis_se_reconnecter_avec_le_nouveau(): void
    {
        $this->actingAs($this->creerClient())
            ->put('/compte/profil', $this->profil(['email' => 'Nouveau-Modif@Example.com', 'current_password' => self::MDP]))
            ->assertRedirect('/compte')->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->post('/login', ['email' => 'modif-' . self::ID . '@example.com', 'password' => self::MDP]);
        $this->assertGuest();
        $this->post('/login', ['email' => 'nouveau-modif@example.com', 'password' => self::MDP])->assertRedirect('/compte');
        $this->assertAuthenticated();
    }

    public function test_changer_d_email_exige_le_bon_mot_de_passe(): void
    {
        $this->actingAs($this->creerClient());

        foreach ([null, 'mauvais', ['x']] as $mdp) {
            $this->put('/compte/profil', $this->profil(['email' => 'pirate@example.com', 'current_password' => $mdp]))
                ->assertSessionHasErrors('current_password');
        }
        $this->assertFalse(DB::table('db_SAE.prospect')->where('email', 'pirate@example.com')->exists());
    }

    public function test_changer_d_email_avec_un_hash_2b(): void
    {
        $client = $this->creerClient();
        $client->mdphash = '$2b$' . substr($client->mdphash, 4);
        $client->save();

        $this->actingAs($client)
            ->put('/compte/profil', $this->profil(['email' => 'nouveau-modif@example.com', 'current_password' => self::MDP]))
            ->assertSessionHasNoErrors();
    }

    public function test_email_deja_utilise(): void
    {
        $this->creerClient(self::ID_AUTRE);

        $this->actingAs($this->creerClient())
            ->put('/compte/profil', $this->profil(['email' => 'MODIF-' . self::ID_AUTRE . '@example.com', 'current_password' => self::MDP]))
            ->assertSessionHasErrors(['email' => 'Cet e-mail est déjà utilisé.']);
    }

    public function test_profil_invalide(): void
    {
        $this->actingAs($this->creerClient());

        $this->put('/compte/profil', ['email' => 'pas-un-email', 'telephone' => 'abc'])
            ->assertSessionHasErrors(['email', 'telephone']);
        $this->put('/compte/profil', ['email' => ['x'], 'telephone' => ['x']])
            ->assertSessionHasErrors(['email', 'telephone']);
    }

    public function test_impossible_de_modifier_un_autre_champ(): void
    {
        $this->actingAs($this->creerClient())
            ->put('/compte/profil', $this->profil(['idprospect' => 1, 'idtypecompte' => 2, 'mdphash' => 'x']));
        $this->put('/compte/adresses/' . self::ID, $this->adresse(['idadresse' => 10, 'idtypeadresse' => 2]));

        $client = Client::findOrFail(self::ID);
        $this->assertSame(1, $client->idtypecompte);
        $this->assertTrue(Hash::check(self::MDP, $client->mdphash));
        $this->assertSame(1, $this->ligneAdresse(self::ID)->idtypeadresse);
    }

    public function test_modifier_une_adresse_sans_commande(): void
    {
        $this->actingAs($this->creerClient())
            ->put('/compte/adresses/' . self::ID, $this->adresse(['ligne2' => 'Bâtiment B', 'idpays' => 2]))
            ->assertRedirect('/compte')->assertSessionHasNoErrors();

        $ligne = $this->ligneAdresse(self::ID);
        $this->assertSame(['2 rue Nouvelle', 'Bâtiment B', 'Lyon', 2], [$ligne->ligne1, $ligne->ligne2, $ligne->ville, $ligne->idpays]);
        $this->get('/compte')->assertSee('2 rue Nouvelle')->assertDontSee('1 rue Ancienne');
    }

    public function test_l_adresse_d_une_commande_passee_n_est_pas_modifiee(): void
    {
        $client = $this->creerClient();
        DB::table('db_SAE.commande')->insert([
            'idcommande' => self::ID, 'idadresse' => self::ID, 'idprospect' => self::ID,
            'idstatutcommande' => 1, 'datecommande' => '2026-01-01', 'montanttotal' => 10,
        ]);

        $this->actingAs($client)->put('/compte/adresses/' . self::ID, $this->adresse())->assertRedirect('/compte');

        // La commande garde l'ancienne adresse, le client n'a plus que la nouvelle
        $this->assertSame('1 rue Ancienne', $this->ligneAdresse(self::ID)->ligne1);
        $this->assertSame(self::ID, DB::table('db_SAE.commande')->where('idcommande', self::ID)->value('idadresse'));
        $liens = DB::table('db_SAE.habiter')->where('idprospect', self::ID)->pluck('idadresse');
        $this->assertCount(1, $liens);
        $this->assertNotSame(self::ID, $liens[0]);
        $this->assertSame('2 rue Nouvelle', $this->ligneAdresse($liens[0])->ligne1);
    }

    public function test_une_adresse_partagee_n_est_modifiee_que_pour_le_client(): void
    {
        $this->creerClient(self::ID_AUTRE);
        $client = $this->creerClient();
        DB::table('db_SAE.habiter')->insert(['idprospect' => self::ID_AUTRE, 'idadresse' => self::ID]);

        $this->actingAs($client)->put('/compte/adresses/' . self::ID, $this->adresse());

        $this->assertSame('1 rue Ancienne', $this->ligneAdresse(self::ID)->ligne1);
    }

    public function test_enregistrer_sans_changement_ne_cree_rien(): void
    {
        $client = $this->creerClient();
        $avant = DB::table('db_SAE.adresse')->count();

        $this->actingAs($client)->put('/compte/adresses/' . self::ID, $this->adresse([
            'ligne1' => '1 rue Ancienne', 'codepostal' => '74000', 'ville' => 'Annecy', 'departement' => 'Haute-Savoie', 'idpays' => '1',
        ]))->assertRedirect('/compte');

        $this->assertSame($avant, DB::table('db_SAE.adresse')->count());
    }

    public function test_adresse_d_un_autre_client_interdite(): void
    {
        $this->creerClient(self::ID_AUTRE);
        $this->actingAs($this->creerClient());

        foreach ([self::ID_AUTRE, '99999999999999999999'] as $id) {
            $this->get('/compte/adresses/' . $id)->assertNotFound();
            $this->put('/compte/adresses/' . $id, $this->adresse())->assertNotFound();
        }
        $this->assertSame('1 rue Ancienne', $this->ligneAdresse(self::ID_AUTRE)->ligne1);
    }

    public function test_ajouter_une_adresse_prend_le_type_du_compte(): void
    {
        $client = $this->creerClient(self::ID, 2);
        DB::table('db_SAE.habiter')->where('idprospect', self::ID)->delete();

        $this->actingAs($client)->post('/compte/adresses', $this->adresse())->assertRedirect('/compte');

        $adresses = Client::findOrFail(self::ID)->adresses;
        $this->assertCount(1, $adresses);
        $this->assertSame('Business', $adresses[0]->typeAdresse->libelletypeadresse);
    }

    public function test_adresse_invalide(): void
    {
        $this->actingAs($this->creerClient());
        $invalide = ['ligne1' => '', 'codepostal' => '74', 'ville' => str_repeat('a', 31), 'departement' => '', 'idpays' => 999];

        $this->put('/compte/adresses/' . self::ID, $invalide)->assertSessionHasErrors(array_keys($invalide));
        $this->post('/compte/adresses', $invalide)->assertSessionHasErrors(array_keys($invalide));
        $this->assertSame('1 rue Ancienne', $this->ligneAdresse(self::ID)->ligne1);
    }
}
