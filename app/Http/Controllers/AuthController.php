<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('login');
    }

    // Étape 1 (sans JS) : valide l'e-mail et renvoie vers l'étape 2 avec l'e-mail mémorisé
    public function checkEmail(Request $request)
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
        ], [
            'email.required' => "L'e-mail est obligatoire.",
            'email.*' => "L'e-mail n'est pas valide.",
        ]);

        return back()
            ->onlyInput('email')
            ->with('step', 2);
    }

    // Connexion par login (e-mail) et mot de passe, pour un compte personnel ou business
    public function login(Request $request)
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => "L'e-mail est obligatoire.",
            'email.*' => "L'e-mail n'est pas valide.",
            'password.*' => 'Le mot de passe est obligatoire.',
        ]);

        $email = Str::lower($request->input('email'));

        // 5 échecs par minute maximum pour un même e-mail depuis une même adresse IP
        $cle = 'login|' . $email . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($cle, 5)) {
            return back()->withErrors([
                'email' => 'Trop de tentatives. Réessayez dans ' . RateLimiter::availableIn($cle) . ' secondes.',
            ])->onlyInput('email');
        }

        // L'e-mail est dans la table prospect : on cherche le client à travers la relation.
        // Auth::attempt vérifie le mot de passe, ouvre la session et change son identifiant.
        $connecte = Auth::attempt([
            'email' => function ($query) use ($email) {
                $query->whereHas('prospect', function ($prospect) use ($email) {
                    $prospect->where('email', $email);
                });
            },
            'password' => $request->input('password'),
        ]);

        if (!$connecte) {
            RateLimiter::hit($cle);

            // Même message si l'e-mail n'existe pas : on ne révèle pas quels comptes existent
            return back()->withErrors([
                'email' => 'Identifiants incorrects.',
            ])->onlyInput('email');
        }

        RateLimiter::clear($cle);

        // Commande déjà commencée : on y retourne. Sinon page demandée avant la connexion, ou compte.
        $defaut = session()->has('commande.idmotorisation') ? 'commande.recapitulatif' : 'account';

        return redirect()->intended(route($defaut));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}