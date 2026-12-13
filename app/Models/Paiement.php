<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Paiement d'une commande (ex. acompte de 250 €), avec son mode de paiement et la carte utilisée
class Paiement extends Model
{
    protected $table = 'db_SAE.paiement';
    protected $primaryKey = 'idpaiement';
    public $timestamps = false;
}
