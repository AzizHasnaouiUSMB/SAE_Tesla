<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Photo extends Model
{
    protected $table = 'db_SAE.photo';
    protected $primaryKey = 'idphoto';
    public $timestamps = false;
}
