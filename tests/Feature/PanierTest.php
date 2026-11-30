<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Commande;
use App\Models\Variante;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Panier et commandes passées. Vraie base : NE PAS utiliser RefreshDatabase.
class PanierTest extends TestCase
{
    use DatabaseTransactions;

    private function variante(): Variante
    {
        return Variante::where('quantitestock', '>=', 3)->firstOrFail();
    }

    private function ajouter($id)
    {
        return $this->from('/accessoires')->post('/panier/accessoires', ['idvariante' => $id]);
    }

    public function test_panier_vide(): void
    {
        $this->get('/panier')->assertOk()->assertSee('Votre panier est vide.')->assertDontSee('nav-panier-nombre');
    }

    public function test_les_accessoires_s_affichent(): void
    {
        $this->get('/accessoires')->assertOk()->assertSee($this->variante()->accessoire->nomaccessoire);
    }

    public function test_vehicule_et_accessoire_dans_le_panier(): void
    {
        $variante = $this->variante();
        $moto = DB::table('db_SAE.motorisation')->orderBy('idmotorisation')->first();
        $this->post('/commande', ['idmotorisation' => $moto->idmotorisation]);
        $this->ajouter($variante->idvariante)->assertRedirect('/panier');
        $this->ajouter($variante->idvariante);

        $this->get('/panier')->assertOk()
            ->assertSee([$moto->nommotorisation, $variante->accessoire->nomaccessoire])
            ->assertSee(number_format($moto->prixbase + 2 * $variante->prixvariante, 2, ',', ' '))
            ->assertSee('<span class="nav-panier-nombre">3</span>', false);

        $this->delete('/panier/vehicule');
        $this->get('/panier')->assertDontSee($moto->nommotorisation . '</strong>', false)->assertSee($variante->accessoire->nomaccessoire);
    }

    public function test_modifier_et_retirer(): void
    {
        $id = $this->variante()->idvariante;
        $this->ajouter($id);
        $this->put("/panier/accessoires/$id", ['quantite' => 3])->assertSessionHasNoErrors();
        $this->assertSame([$id => 3], session('panier.accessoires'));

        foreach ([0, -1, 'abc', 1001] as $mauvaise) {
            $this->put("/panier/accessoires/$id", ['quantite' => $mauvaise])->assertSessionHasErrors('quantite');
        }
        $this->put('/panier/accessoires/999999', ['quantite' => 1])->assertNotFound();

        $this->delete("/panier/accessoires/$id");
        $this->assertSame([], session('panier.accessoires'));
    }

    public function test_stock(): void
    {
        $variante = $this->variante();
        $id = $variante->idvariante;
        $this->ajouter($id);
        $this->put("/panier/accessoires/$id", ['quantite' => 3]);

        DB::table('db_SAE.variante')->where('idvariante', $id)->update(['quantitestock' => 2]);
        $this->put("/panier/accessoires/$id", ['quantite' => 3])->assertSessionHasErrors('panier');
        $this->get('/panier')->assertSee('Le stock a changé');
        $this->assertSame([$id => 2], session('panier.accessoires'));
        $this->ajouter($id)->assertSessionHasErrors('panier');

        DB::table('db_SAE.variante')->where('idvariante', $id)->update(['quantitestock' => 0]);
        $this->get('/panier')->assertSee('Votre panier est vide.');
    }

    public function test_article_invalide(): void
    {
        $this->ajouter('abc')->assertSessionHasErrors('idvariante');
        $this->ajouter('99999999999')->assertSessionHasErrors('idvariante');
        $this->ajouter(2147483647)->assertNotFound();
    }

    public function test_les_commandes_sont_reservees_au_client_connecte(): void
    {
        $this->get('/compte/commandes')->assertRedirect('/login');
    }

    public function test_un_client_voit_ses_commandes_et_pas_celles_des_autres(): void
    {
        $voiture = Commande::whereHas('voiture')->firstOrFail();
        $accessoire = Commande::whereHas('accessoires.lignes')->where('idprospect', '<>', $voiture->idprospect)->firstOrFail();

        foreach ([$voiture, $accessoire] as $commande) {
            $autre = $commande->is($voiture) ? $accessoire : $voiture;
            $page = $this->actingAs(Client::findOrFail($commande->idprospect))->get('/compte/commandes');
            $page->assertOk()->assertSee("Commande n° {$commande->idcommande}</h2>", false)
                ->assertDontSee("Commande n° {$autre->idcommande}</h2>", false);
        }
        $page->assertSee($accessoire->accessoires->lignes->first()->variante->accessoire->nomaccessoire);
    }

    // Toutes les commandes de la base doivent pouvoir s'afficher
    public function test_la_page_fonctionne_pour_tous_les_clients(): void
    {
        foreach (Client::has('commandes')->get() as $client) {
            $this->actingAs($client)->get('/compte/commandes')->assertOk();
        }
    }
}
