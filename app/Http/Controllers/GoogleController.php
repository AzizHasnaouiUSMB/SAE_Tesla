<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

// Tâche 20 : se connecter à son compte client (personnel ou business) avec son compte Google,
// sans saisir d'e-mail ni de mot de passe. L'adresse Google doit être celle du compte Tesla.
class GoogleController extends Controller
{
    // Bouton « Continuer avec Google » : on envoie le visiteur sur la page de connexion de Google
    public function rediriger(Request $request)
    {
        if (!config('services.google.client_id') || !config('services.google.client_secret')) {
            return redirect()->route('login')->withErrors(['google' => "La connexion avec Google n'est pas disponible pour le moment."]);
        }

        // Valeur au hasard que Google nous renvoie : prouve que le retour vient bien de notre demande
        $state = Str::random(40);
        $request->session()->put('google.state', $state);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => route('auth.google.retour'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]));
    }

    // Retour de Google : on récupère l'e-mail du compte Google et on connecte le client qui a cet e-mail
    public function retour(Request $request)
    {
        $state = $request->session()->pull('google.state');
        $erreur = fn (string $message) => redirect()->route('login')->withErrors(['google' => $message]);

        if (!$state || !is_string($request->query('state')) || !hash_equals($state, $request->query('state'))) {
            return $erreur('La connexion avec Google a échoué. Réessayez.');
        }
        // Le visiteur a annulé sur la page de Google
        if ($request->query('error') || !is_string($request->query('code'))) {
            return $erreur('La connexion avec Google a été annulée.');
        }

        // Le code donné par Google est échangé contre un jeton d'accès
        $jeton = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'code' => $request->query('code'),
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => route('auth.google.retour'),
            'grant_type' => 'authorization_code',
        ]);
        if (!$jeton->successful() || !$jeton->json('access_token')) {
            return $erreur('La connexion avec Google a échoué. Réessayez.');
        }

        // Profil du compte Google : e-mail, et si Google a vérifié que cet e-mail lui appartient
        $profil = Http::withToken($jeton->json('access_token'))->get('https://openidconnect.googleapis.com/v1/userinfo');
        $email = $profil->json('email');
        if (!$profil->successful() || !is_string($email) || $profil->json('email_verified') !== true) {
            return $erreur("Votre adresse Google n'a pas pu être vérifiée.");
        }

        // Même recherche que la connexion par mot de passe : l'e-mail est dans la table prospect
        $email = Str::lower($email);
        $client = Client::whereHas('prospect', fn ($prospect) => $prospect->where('email', $email))->first();
        if (!$client) {
            return $erreur("Aucun compte Tesla n'utilise l'adresse $email. Créez un compte ou connectez-vous avec votre mot de passe.");
        }

        Auth::login($client);
        $request->session()->regenerate();

        // Comme la connexion par mot de passe : retour à la commande commencée, sinon au compte
        $defaut = session()->has('commande.idmotorisation') ? 'commande.recapitulatif' : 'account';

        return redirect()->intended(route($defaut));
    }
}
