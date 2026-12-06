<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Caracteristique extends Model
{
    protected $table = 'db_SAE.caracteristique';
    protected $primaryKey = 'idcaracteristique';
    public $timestamps = false;
}
