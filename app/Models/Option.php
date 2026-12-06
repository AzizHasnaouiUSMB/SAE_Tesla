<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

// Option de configuration d'un véhicule (couleur, jantes, attelage, conduite automatique...)
class Option extends Model
{
    protected $table = 'db_SAE.option';
    protected $primaryKey = 'idoption';
    public $timestamps = false;

    // Fonctionnalités détaillées de l'option (table « detenir »)
    public function caracteristiques(): BelongsToMany
    {
        return $this->belongsToMany(Caracteristique::class, 'db_SAE.detenir', 'idoption', 'idcaracteristique')
            ->orderBy('idcaracteristique');
    }

    // Nom de dossier des photos d'une couleur, ex. « Rouge Ultra » => « rouge-ultra »
    public function slug(): string
    {
        return Str::slug($this->nomoption);
    }
}
