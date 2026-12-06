<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Centre Tesla (lieu des essais et des livraisons)
class CentreTesla extends Model
{
    protected $table = 'db_SAE.centretesla';
    protected $primaryKey = 'idcentre';
    public $timestamps = false;

    public function adresse(): BelongsTo
    {
        return $this->belongsTo(Adresse::class, 'idadresse', 'idadresse');
    }
}
