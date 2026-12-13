<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Configuration d'un véhicule commandé (motorisation, centre, prix) ; ses options sont dans la table « choisir »
class Configuration extends Model
{
    protected $table = 'db_SAE.configuration';
    protected $primaryKey = 'idconfiguration';
    public $timestamps = false;
}
