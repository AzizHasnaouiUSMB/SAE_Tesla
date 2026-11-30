<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

// Une commande est soit une commande de voiture, soit une commande d'accessoires
class Commande extends Model
{
    protected $table = 'db_SAE.commande';
    protected $primaryKey = 'idcommande';
    public $timestamps = false;

    protected $casts = [
        'datecommande' => 'date',
        'montanttotal' => 'float',
    ];

    public function statut(): BelongsTo
    {
        return $this->belongsTo(StatutCommande::class, 'idstatutcommande', 'idstatutcommande');
    }

    public function voiture(): HasOne
    {
        return $this->hasOne(CommandeVoiture::class, 'idcommande', 'idcommande');
    }

    public function accessoires(): HasOne
    {
        return $this->hasOne(CommandeAccessoire::class, 'idcommande', 'idcommande');
    }
}
