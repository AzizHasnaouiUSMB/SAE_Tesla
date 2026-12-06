<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Réservation d'un essai : un visiteur (prospect), un modèle, une motorisation (facultative), un centre, une date
class Essai extends Model
{
    protected $table = 'db_SAE.essai';
    protected $primaryKey = 'idessai';
    public $timestamps = false;

    protected $fillable = ['idmodele', 'idprospect', 'idcentre', 'idmotorisation', 'dateheure'];

    protected $casts = [
        'dateheure' => 'datetime',
    ];

    public function modele(): BelongsTo
    {
        return $this->belongsTo(Modele::class, 'idmodele', 'idmodele');
    }

    public function motorisation(): BelongsTo
    {
        return $this->belongsTo(Motorisation::class, 'idmotorisation', 'idmotorisation');
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(CentreTesla::class, 'idcentre', 'idcentre');
    }

    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Prospect::class, 'idprospect', 'idprospect');
    }
}
