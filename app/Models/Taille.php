<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Taille extends Model
{
    protected $table = 'db_SAE.taille';
    protected $primaryKey = 'idtaille';
    public $timestamps = false;
}
