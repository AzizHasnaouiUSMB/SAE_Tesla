<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StatutCommande extends Model
{
    protected $table = 'db_SAE.statutcommande';
    protected $primaryKey = 'idstatutcommande';
    public $timestamps = false;
}
