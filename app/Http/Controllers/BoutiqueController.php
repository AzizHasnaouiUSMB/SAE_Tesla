<?php

namespace App\Http\Controllers;

use App\Models\Accessoire;
use App\Models\Caracteristique;
use App\Models\Categorie;
use App\Models\Photo;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Boutique comme shop.tesla.com : pages des catégories (/boutique/vetements/homme/...) et fiche d'un article
class BoutiqueController extends Controller
{
    // Page d'une catégorie, trouvée grâce à son chemin : « vetements/homme/casquettes-et-bonnets »
    public function categorie(?string $chemin = null)
    {
        $categories = Categorie::orderBy('idcategorie')->get();
        $categorie = $this->trouverCategorie($categories, $chemin);

        // Sans chemin : les grandes catégories (Recharge, Vêtements...)
        if (!$categorie) {
            return view('boutique.categorie', [
                'categorie' => null,
                'filAriane' => collect(),
                'sections' => [],
                'cartes' => collect(),
                'principales' => $categories->whereNull('cat_idcategorie')->values(),
                'urls' => $this->urls($categories),
            ]);
        }

        // Une section par sous-catégorie (comme la page « Homme » de Tesla), sinon les articles de la catégorie
        $sections = [];
        foreach ($categories->where('cat_idcategorie', $categorie->idcategorie) as $enfant) {
            $cartes = $this->cartes($this->accessoiresDe($categories, $enfant));
            if ($cartes->isNotEmpty()) {
                $sections[] = ['categorie' => $enfant, 'cartes' => $cartes];
            }
        }

        return view('boutique.categorie', [
            'categorie' => $categorie,
            'filAriane' => $this->ancetres($categories, $categorie),
            'sections' => $sections,
            'cartes' => $sections ? collect() : $this->cartes($this->accessoiresDe($categories, $categorie)),
            'principales' => $categories->whereNull('cat_idcategorie')->values(),
            'urls' => $this->urls($categories),
        ]);
    }

    // Fiche d'un article : photos, couleurs, prix, stock, description et caractéristiques
    public function produit(Request $request, $id)
    {
        $accessoire = Accessoire::with('variantes.couleur', 'variantes.taille')->findOrFail($id);
        $variantes = $accessoire->variantes->sortBy('idvariante')->values();
        abort_if($variantes->isEmpty(), 404);

        // Couleurs proposées (sans doublon) ; la couleur choisie vient de l'URL (?couleur=noir),
        // sinon on prend la première couleur encore en stock
        $couleurs = $variantes->pluck('couleur')->filter()->unique('idcouleur')->values();
        $couleur = $couleurs->first(fn ($c) => Str::slug($c->libellecouleur) === $request->query('couleur'))
            ?? $couleurs->first(fn ($c) => $variantes->where('idcouleur', $c->idcouleur)->sum('quantitestock') > 0)
            ?? $couleurs->first();

        // Variantes de cette couleur (une par taille pour un vêtement, une seule pour une casquette)
        $variantesCouleur = $couleur ? $variantes->where('idcouleur', $couleur->idcouleur)->values() : $variantes;
        $epuise = $variantesCouleur->sum('quantitestock') === 0;

        // Photos de la couleur choisie : la couleur est dans le nom du fichier (…-noir-1.jpg)
        $photos = Photo::where('idaccessoire', $accessoire->idaccessoire)->orderBy('url')->get()
            ->filter(fn ($p) => file_exists(public_path(ltrim($p->url, '/'))));
        $photos = $this->photosDeCouleur($photos, $couleur ? $couleur->libellecouleur : null);

        // Caractéristiques (table « decrire »)
        $caracteristiques = Caracteristique::whereIn('idcaracteristique',
            DB::table('db_SAE.decrire')->where('idaccessoire', $accessoire->idaccessoire)->pluck('idcaracteristique')
        )->orderBy('idcaracteristique')->get();

        // Fil d'Ariane et articles recommandés : ceux de la même catégorie
        $categories = Categorie::orderBy('idcategorie')->get();
        $categorie = $categories->firstWhere('idcategorie',
            DB::table('db_SAE.classer')->where('idaccessoire', $accessoire->idaccessoire)->value('idcategorie'));
        $recommandes = $categorie
            ? $this->cartes($categorie->accessoires()->where('db_SAE.accessoire.idaccessoire', '!=', $accessoire->idaccessoire)->get())->take(4)
            : collect();

        return view('boutique.produit', [
            'accessoire' => $accessoire,
            'couleurs' => $couleurs,
            'couleur' => $couleur,
            'variantes' => $variantes,
            'variantesCouleur' => $variantesCouleur,
            'epuise' => $epuise,
            'photos' => $photos->values(),
            'caracteristiques' => $caracteristiques,
            'filAriane' => $categorie ? $this->ancetres($categories, $categorie) : collect(),
            'recommandes' => $recommandes,
            'principales' => $categories->whereNull('cat_idcategorie')->values(),
            'urls' => $this->urls($categories),
        ]);
    }

    // Suit le chemin depuis les grandes catégories : vetements -> homme -> casquettes-et-bonnets
    private function trouverCategorie(Collection $categories, ?string $chemin): ?Categorie
    {
        if (!$chemin) {
            return null;
        }

        $parent = null;
        $categorie = null;
        foreach (explode('/', trim($chemin, '/')) as $morceau) {
            $categorie = $categories->first(fn ($c) => $c->cat_idcategorie == $parent && $c->slug() === $morceau);
            abort_if(!$categorie, 404);
            $parent = $categorie->idcategorie;
        }

        return $categorie;
    }

    // La catégorie et toutes celles au-dessus, de la plus haute à la plus basse
    private function ancetres(Collection $categories, Categorie $categorie): Collection
    {
        $liste = collect([$categorie]);
        while ($categorie->cat_idcategorie) {
            $categorie = $categories->firstWhere('idcategorie', $categorie->cat_idcategorie);
            $liste->prepend($categorie);
        }
        return $liste;
    }

    // Adresse de chaque catégorie : idcategorie => /boutique/vetements/homme/...
    private function urls(Collection $categories): array
    {
        $urls = [];
        foreach ($categories as $categorie) {
            $chemin = $this->ancetres($categories, $categorie)->map(fn ($c) => $c->slug())->implode('/');
            $urls[$categorie->idcategorie] = route('boutique', $chemin);
        }
        return $urls;
    }

    // Articles de la catégorie et de toutes ses sous-catégories
    private function accessoiresDe(Collection $categories, Categorie $categorie): Collection
    {
        $ids = [$categorie->idcategorie];
        for ($i = 0; $i < count($ids); $i++) {
            foreach ($categories->where('cat_idcategorie', $ids[$i]) as $enfant) {
                $ids[] = $enfant->idcategorie;
            }
        }

        return Accessoire::whereIn('idaccessoire', DB::table('db_SAE.classer')->whereIn('idcategorie', $ids)->pluck('idaccessoire'))
            ->orderBy('idaccessoire', 'desc')
            ->get();
    }

    // Données d'une carte article : photo, prix, couleurs, épuisé ou non
    private function cartes(Collection $accessoires): Collection
    {
        $accessoires->load('variantes.couleur');
        $photos = Photo::whereIn('idaccessoire', $accessoires->pluck('idaccessoire'))->orderBy('url')->get()
            ->filter(fn ($p) => file_exists(public_path(ltrim($p->url, '/'))))
            ->groupBy('idaccessoire');

        return $accessoires->filter(fn ($a) => $a->variantes->isNotEmpty())->map(function ($accessoire) use ($photos) {
            $variantes = $accessoire->variantes;
            $couleurs = $variantes->pluck('couleur')->filter()->unique('idcouleur')->values();

            // Photo de la première couleur en stock (sinon de la première couleur)
            $couleur = $couleurs->first(fn ($c) => $variantes->where('idcouleur', $c->idcouleur)->sum('quantitestock') > 0) ?? $couleurs->first();
            $photo = $this->photosDeCouleur($photos->get($accessoire->idaccessoire, collect()), $couleur?->libellecouleur)->first();

            return (object) [
                'accessoire' => $accessoire,
                'image' => $photo?->url,
                'prix' => $variantes->min('prixvariante'),
                'couleurs' => $couleurs,
                'epuise' => $variantes->sum('quantitestock') === 0,
            ];
        })->values();
    }

    // Garde les photos dont le nom contient la couleur (…-noir-1.jpg) ; s'il n'y en a pas, toutes les photos
    private function photosDeCouleur(Collection $photos, ?string $couleur): Collection
    {
        if (!$couleur) {
            return $photos->values();
        }
        $enCouleur = $photos->filter(fn ($p) => str_contains(basename($p->url), '-' . Str::slug($couleur) . '-'));
        return ($enCouleur->isNotEmpty() ? $enCouleur : $photos)->values();
    }
}
