<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientBusiness extends Model
{
    protected $table = 'db_SAE.clientbusiness';
    protected $primaryKey = 'idprospect';
    public $incrementing = false;
    public $timestamps = false;
}
