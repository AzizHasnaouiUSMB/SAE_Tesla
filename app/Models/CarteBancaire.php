<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Carte d'un client : on ne garde que les 4 derniers chiffres, jamais le numéro complet ni le CVV
class CarteBancaire extends Model
{
    protected $table = 'db_SAE.cartebancaire';
    protected $primaryKey = 'idcarte';
    public $timestamps = false;
}
