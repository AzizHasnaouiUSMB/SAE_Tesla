<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Commande;
use App\Models\Photo;
use App\Models\Variante;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

    // US « visualiser les accessoires du panier » : photo dans la couleur choisie et lien vers la fiche
    public function test_un_accessoire_du_panier_montre_sa_photo_de_couleur_et_sa_fiche(): void
    {
        // Une variante en stock dont l'accessoire a plusieurs couleurs et une photo propre à la sienne
        $variante = null;
        foreach (Variante::with('couleur', 'accessoire.variantes')->whereNotNull('idcouleur')->where('quantitestock', '>', 0)->orderBy('idvariante')->get() as $v) {
            $slug = Str::slug($v->couleur->libellecouleur);
            $photo = Photo::desAccessoires([$v->idaccessoire])->get($v->idaccessoire, collect())
                ->first(fn ($p) => str_contains(basename($p->url), "-$slug-"));
            if ($photo && $v->accessoire->variantes->pluck('idcouleur')->unique()->count() > 1) {
                $variante = $v;
                break;
            }
        }
        if (!$variante) {
            $this->markTestSkipped("Aucun accessoire en stock n'a de photo par couleur.");
        }

        $this->ajouter($variante->idvariante);

        $this->get('/panier')->assertOk()
            ->assertSee(asset(ltrim($photo->url, '/')), false)
            ->assertSee(route('boutique.produit', $variante->idaccessoire) . '?couleur=' . $slug, false);
    }

    public function test_un_accessoire_sans_photo_reste_affiche(): void
    {
        $variante = $this->variante();
        DB::table('db_SAE.photo')->where('idaccessoire', $variante->idaccessoire)->delete();

        $this->ajouter($variante->idvariante);

        $this->get('/panier')->assertOk()
            ->assertSee($variante->accessoire->nomaccessoire)
            ->assertSee(route('boutique.produit', $variante->idaccessoire), false);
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

    // US : un visiteur met 2 casquettes noires dans son panier (une pour lui, une à offrir)
    public function test_un_visiteur_ajoute_2_casquettes_noires_depuis_la_fiche(): void
    {
        $variante = Variante::with('accessoire', 'couleur')
            ->whereHas('couleur', fn ($q) => $q->where('libellecouleur', 'Noir'))
            ->whereHas('accessoire', fn ($q) => $q->where('nomaccessoire', 'ilike', '%casquette%'))
            ->where('quantitestock', '>=', 2)
            ->firstOrFail();
        $fiche = '/boutique/produit/' . $variante->idaccessoire . '?couleur=noir';

        $this->assertGuest();
        $this->get($fiche)->assertOk()
            ->assertSee('name="quantite"', false)
            ->assertSee('<option value="2"', false);

        $this->from($fiche)->post('/panier/accessoires', ['idvariante' => $variante->idvariante, 'quantite' => 2])
            ->assertRedirect('/panier')
            ->assertSessionHas('message', '2 articles ont été ajoutés au panier.');
        $this->assertSame([$variante->idvariante => 2], session('panier.accessoires'));

        $this->get('/panier')->assertOk()
            ->assertSee($variante->accessoire->nomaccessoire)
            ->assertSee('Noir')
            ->assertSee('value="2"', false);
    }

    public function test_la_quantite_ajoutee_respecte_le_stock(): void
    {
        $variante = $this->variante();
        $id = $variante->idvariante;
        DB::table('db_SAE.variante')->where('idvariante', $id)->update(['quantitestock' => 3]);

        $this->post('/panier/accessoires', ['idvariante' => $id, 'quantite' => 2]);
        $this->from('/accessoires')->post('/panier/accessoires', ['idvariante' => $id, 'quantite' => 2])
            ->assertSessionHasErrors('panier');
        $this->assertSame([$id => 2], session('panier.accessoires'));

        foreach (['abc', 0, -1, 1001] as $quantite) {
            $this->from('/accessoires')->post('/panier/accessoires', ['idvariante' => $id, 'quantite' => $quantite])
                ->assertSessionHasErrors('quantite');
        }
        $this->assertSame([$id => 2], session('panier.accessoires'));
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
