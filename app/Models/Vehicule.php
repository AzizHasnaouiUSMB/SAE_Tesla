<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vehicule extends Model
{
    protected $table = 'db_SAE.vehicule';
    protected $primaryKey = 'idvehicule';
    public $timestamps = false;

    public function motorisation(): BelongsTo
    {
        return $this->belongsTo(Motorisation::class, 'idmotorisation', 'idmotorisation');
    }
}
