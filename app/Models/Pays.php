<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pays extends Model
{
    protected $table = 'db_SAE.pays';
    protected $primaryKey = 'idpays';
    public $timestamps = false;
}
