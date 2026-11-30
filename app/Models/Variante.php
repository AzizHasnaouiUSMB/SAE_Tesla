<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Un accessoire dans une taille et une couleur données (c'est elle qui a un prix et un stock)
class Variante extends Model
{
    protected $table = 'db_SAE.variante';
    protected $primaryKey = 'idvariante';
    public $timestamps = false;

    protected $casts = [
        'prixvariante' => 'float',
        'quantitestock' => 'integer',
    ];

    public function accessoire(): BelongsTo
    {
        return $this->belongsTo(Accessoire::class, 'idaccessoire', 'idaccessoire');
    }

    public function taille(): BelongsTo
    {
        return $this->belongsTo(Taille::class, 'idtaille', 'idtaille');
    }

    public function couleur(): BelongsTo
    {
        return $this->belongsTo(Couleur::class, 'idcouleur', 'idcouleur');
    }

    // Ex. « Noir / M », ou une chaîne vide s'il n'y a ni couleur ni taille
    public function libelle(): string
    {
        return implode(' / ', array_filter([$this->couleur?->libellecouleur, $this->taille?->libelletaille]));
    }
}
