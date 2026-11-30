<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Accessoire extends Model
{
    protected $table = 'db_SAE.accessoire';
    protected $primaryKey = 'idaccessoire';
    public $timestamps = false;

    public function variantes(): HasMany
    {
        return $this->hasMany(Variante::class, 'idaccessoire', 'idaccessoire');
    }
}
