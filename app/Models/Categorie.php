<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

// Catégorie de la boutique, rangée en arbre : Vêtements > Homme > Casquettes et bonnets
class Categorie extends Model
{
    protected $table = 'db_SAE.categorie';
    protected $primaryKey = 'idcategorie';
    public $timestamps = false;

    // Catégorie au-dessus (vide pour Recharge, Vêtements...)
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Categorie::class, 'cat_idcategorie', 'idcategorie');
    }

    // Sous-catégories
    public function enfants(): HasMany
    {
        return $this->hasMany(Categorie::class, 'cat_idcategorie', 'idcategorie')->orderBy('idcategorie');
    }

    // Accessoires rangés directement dans cette catégorie (table « classer »)
    public function accessoires(): BelongsToMany
    {
        return $this->belongsToMany(Accessoire::class, 'db_SAE.classer', 'idcategorie', 'idaccessoire');
    }

    // Morceau d'adresse : « Casquettes et bonnets » => « casquettes-et-bonnets »
    public function slug(): string
    {
        return Str::slug($this->libellecategorie);
    }
}
