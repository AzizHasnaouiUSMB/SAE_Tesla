<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BeerController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\InscriptionController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdresseController;
use App\Http\Controllers\ModeleController;
use App\Http\Controllers\CommandeController;
use App\Http\Controllers\AccessoireController;
use App\Http\Controllers\PanierController;
use App\Http\Controllers\BoutiqueController;
use App\Http\Controllers\EssaiController;
use App\Http\Controllers\AcompteController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\CommandeAccessoiresController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/


// Page d'accueil : carrousel des modèles (comme tesla.com)
Route::get('/', [ModeleController::class, 'index'])->name('accueil');
Route::get("/beers",[BeerController::class, "index" ]);

Route::get("/beer/add",[ BeerController::class, 'add' ]);
Route::post("/beer/save", [ BeerController::class, 'save']);

// Page d'un modèle
Route::get('/vehicules/{id}', [ModeleController::class, 'show'])->whereNumber('id')->name('vehicules.show');

// Commande d'un véhicule neuf : choix de la motorisation, puis récapitulatif
Route::get('/vehicules/{id}/commander', [CommandeController::class, 'configurer'])->whereNumber('id')->name('commande.configurer');
Route::post('/commande', [CommandeController::class, 'demarrer'])->name('commande.demarrer');
Route::get('/commande', [CommandeController::class, 'recapitulatif'])->name('commande.recapitulatif');
Route::get('/commande/pdf', [CommandeController::class, 'telechargerPdf'])->name('commande.pdf');
// Visiteur : création du compte (personnel ou business), des adresses et de la carte depuis la commande
Route::post('/commande/compte', [CommandeController::class, 'creerCompte'])->middleware('throttle:10,1')->name('commande.compte');

// Réservation d'un essai (throttle:10,1 = 10 envois par minute maximum)
Route::get('/essai', [EssaiController::class, 'formulaire'])->name('essai');
Route::post('/essai', [EssaiController::class, 'reserver'])->middleware('throttle:10,1')->name('essai.reserver');
Route::get('/essai/confirmation', [EssaiController::class, 'confirmation'])->name('essai.confirmation');

// Accessoires et panier (le panier est gardé dans la session, même sans être connecté)
Route::get('/accessoires', [AccessoireController::class, 'index'])->name('accessoires');

// Boutique comme shop.tesla.com : fiche d'un article, puis catégories par leur chemin (/boutique/vetements/homme/...)
Route::get('/boutique/produit/{id}', [BoutiqueController::class, 'produit'])->whereNumber('id')->name('boutique.produit');
Route::get('/boutique/{chemin?}', [BoutiqueController::class, 'categorie'])->where('chemin', '[a-z0-9/-]+')->name('boutique');
Route::get('/panier', [PanierController::class, 'index'])->name('panier');
Route::post('/panier/accessoires', [PanierController::class, 'ajouter'])->name('panier.ajouter');
Route::put('/panier/accessoires/{id}', [PanierController::class, 'modifier'])->whereNumber('id')->name('panier.modifier');
Route::delete('/panier/accessoires/{id}', [PanierController::class, 'retirer'])->whereNumber('id')->name('panier.retirer');
Route::delete('/panier/vehicule', [PanierController::class, 'retirerVehicule'])->name('panier.vehicule.retirer');


Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login/email', [AuthController::class, 'checkEmail'])->name('login.email');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    
    // Création d'un compte personnel (throttle:10,1 = 10 envois par minute maximum)
    Route::get('/register', [InscriptionController::class, 'formulaire'])->name('register');
    Route::post('/register', [InscriptionController::class, 'creer'])->middleware('throttle:10,1')->name('register.post');

    // Connexion avec un compte Google (tâche 20)
    Route::get('/auth/google', [GoogleController::class, 'rediriger'])->middleware('throttle:10,1')->name('auth.google');
    Route::get('/auth/google/retour', [GoogleController::class, 'retour'])->middleware('throttle:10,1')->name('auth.google.retour');
});

// Espace compte accessible uniquement si CONNECTÉ
Route::middleware('auth')->group(function () {
    Route::get('/compte', [AccountController::class, 'index'])->name('account');
    Route::get('/compte/commandes', [AccountController::class, 'commandes'])->name('account.commandes');

    // Modification du profil (throttle : on ne peut pas essayer des mots de passe en boucle)
    Route::get('/compte/profil', [AccountController::class, 'modifier'])->name('account.profil');
    Route::put('/compte/profil', [AccountController::class, 'enregistrer'])->middleware('throttle:10,1')->name('account.profil.enregistrer');

    // Ajout et modification d'une adresse
    Route::get('/compte/adresses/ajouter', [AdresseController::class, 'ajouter'])->name('account.adresse.ajouter');
    Route::post('/compte/adresses', [AdresseController::class, 'creer'])->name('account.adresse.creer');
    Route::get('/compte/adresses/{id}', [AdresseController::class, 'modifier'])->whereNumber('id')->name('account.adresse.modifier');
    Route::put('/compte/adresses/{id}', [AdresseController::class, 'enregistrer'])->whereNumber('id')->name('account.adresse.enregistrer');

    // Paiement de l'acompte du véhicule : carte bancaire (tâche 16) ou Stripe (tâche 19)
    Route::post('/commande/acompte', [AcompteController::class, 'payer'])->middleware('throttle:10,1')->name('commande.acompte');
    Route::get('/commande/acompte/stripe', [AcompteController::class, 'retourStripe'])->name('commande.acompte.stripe');
    Route::get('/commande/confirmation/{id}', [AcompteController::class, 'confirmation'])->whereNumber('id')->name('commande.confirmation');

    
    // Commande des accessoires du panier (tâche 36)
    Route::get('/panier/commande', [CommandeAccessoiresController::class, 'formulaire'])->name('panier.commande');
    Route::post('/panier/commande', [CommandeAccessoiresController::class, 'commander'])->middleware('throttle:10,1')->name('panier.commander');
    Route::get('/panier/commande/{id}', [CommandeAccessoiresController::class, 'confirmation'])->whereNumber('id')->name('panier.confirmation');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});