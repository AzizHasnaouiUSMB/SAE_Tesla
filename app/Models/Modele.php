<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Modele extends Model
{
    // La table est dans le schéma db_SAE (le search_path de Laravel pointe sur test_jojo)
    protected $table = 'db_SAE.modele';
    protected $primaryKey = 'idmodele';
    public $timestamps = false;

    protected $casts = [
        'essaipossible' => 'boolean',
    ];

    public function motorisations(): HasMany
    {
        return $this->hasMany(Motorisation::class, 'idmodele', 'idmodele');
    }
}
