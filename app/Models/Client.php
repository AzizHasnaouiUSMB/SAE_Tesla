<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

// Compte client qui se connecte au site (déclaré dans config/auth.php).
// L'e-mail et le nom sont dans prospect, le mot de passe (hash) dans client.
class Client extends Authenticatable
{
    protected $table = 'db_SAE.client';
    protected $primaryKey = 'idprospect';
    public $incrementing = false;
    public $timestamps = false;

    protected $hidden = ['mdphash'];

    protected $casts = [
        'auth2fa' => 'boolean',
    ];

    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Prospect::class, 'idprospect', 'idprospect');
    }

    public function typeCompte(): BelongsTo
    {
        return $this->belongsTo(TypeCompte::class, 'idtypecompte', 'idtypecompte');
    }

    // Rempli seulement pour un compte business
    public function business(): HasOne
    {
        return $this->hasOne(ClientBusiness::class, 'idprospect', 'idprospect');
    }

    // Adresses du client : la table « habiter » relie client et adresse
    public function adresses(): BelongsToMany
    {
        return $this->belongsToMany(Adresse::class, 'db_SAE.habiter', 'idprospect', 'idadresse')
            ->orderBy('idadresse');
    }

    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class, 'idprospect', 'idprospect');
    }

    // Colonne qui contient le mot de passe haché.
    // Les hash de la base commencent par $2b$ : c'est le même bcrypt que le $2y$ de PHP,
    // mais Laravel n'accepte que $2y$, donc on remplace le préfixe à la lecture.
    public function getAuthPassword()
    {
        return Str::replaceStart('$2b$', '$2y$', $this->mdphash);
    }

    // Pas de colonne remember_token dans la table : « se souvenir de moi » est désactivé
    public function getRememberTokenName()
    {
        return '';
    }
}
