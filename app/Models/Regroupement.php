<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Regroupement extends Model
{
    protected $table = 'db_SAE.regroupement';
    protected $primaryKey = 'idregroupement';
    public $timestamps = false;

    // Accessoires de ce regroupement (ex. « Meilleures ventes », « Idées cadeaux »)
    public function accessoires(): BelongsToMany
    {
        return $this->belongsToMany(Accessoire::class, 'db_SAE.regrouper_accessoire', 'idregroupement', 'idaccessoire');
    }
}
