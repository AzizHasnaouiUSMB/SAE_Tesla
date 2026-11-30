<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommandeVoiture extends Model
{
    protected $table = 'db_SAE.commandevoiture';
    protected $primaryKey = 'idcommande';
    public $timestamps = false;

    public function vehicule(): BelongsTo
    {
        return $this->belongsTo(Vehicule::class, 'idvehicule', 'idvehicule');
    }
}
