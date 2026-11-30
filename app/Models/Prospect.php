<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prospect extends Model
{
    protected $table = 'db_SAE.prospect';
    protected $primaryKey = 'idprospect';
    public $timestamps = false;
}
