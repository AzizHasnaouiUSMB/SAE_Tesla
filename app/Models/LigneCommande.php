<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneCommande extends Model
{
    protected $table = 'db_SAE.lignecommande';
    protected $primaryKey = 'idligne';
    public $timestamps = false;

    public function variante(): BelongsTo
    {
        return $this->belongsTo(Variante::class, 'idvariante', 'idvariante');
    }
}
