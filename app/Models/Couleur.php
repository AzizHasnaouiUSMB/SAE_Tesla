<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Couleur extends Model
{
    protected $table = 'db_SAE.couleur';
    protected $primaryKey = 'idcouleur';
    public $timestamps = false;
}
