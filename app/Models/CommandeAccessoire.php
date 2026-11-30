<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommandeAccessoire extends Model
{
    protected $table = 'db_SAE.commandeaccessoire';
    protected $primaryKey = 'idcommande';
    public $timestamps = false;

    public function lignes(): HasMany
    {
        return $this->hasMany(LigneCommande::class, 'idcommande', 'idcommande');
    }
}
