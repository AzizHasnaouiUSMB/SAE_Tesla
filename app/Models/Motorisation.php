<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Motorisation extends Model
{
    protected $table = 'db_SAE.motorisation';
    protected $primaryKey = 'idmotorisation';
    public $timestamps = false;

    protected $casts = [
        'autonomiewltp' => 'integer',
        'vitessemax' => 'integer',
        'acceleration0a100' => 'float',
        'rechargesupercharge15mn' => 'integer',
        'prixbase' => 'float',
    ];

    public function modele(): BelongsTo
    {
        return $this->belongsTo(Modele::class, 'idmodele', 'idmodele');
    }

    // Options proposées pour cette motorisation (table « proposer ») :
    // $option->pivot->prixoption, ->tarification (Inclus, Prix fixe, Abonnement mensuel), ->estobligatoire
    public function options(): BelongsToMany
    {
        return $this->belongsToMany(Option::class, 'db_SAE.proposer', 'idmotorisation', 'idoption')
            ->withPivot('tarification', 'estobligatoire', 'prixoption')
            ->orderBy('db_SAE.option.idoption');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class, 'idmotorisation', 'idmotorisation')->orderBy('idphoto');
    }

    // Photos dont le fichier existe vraiment dans public/ (certaines manquent, ex. Model S et X),
    // rangées dans le même ordre que sur tesla.com
    public function photosDisponibles()
    {
        // Fin du nom de fichier => position dans la galerie
        // (« sieges-arriere » est testé avant « arriere » car il finit pareil)
        $ordre = [
            'sieges-arriere' => 5,
            'exterieur' => 0,
            'profil' => 1,
            'arriere' => 2,
            'jantes' => 3,
            'interieur' => 4,
        ];

        return $this->photos
            ->filter(function ($photo) {
                return file_exists(public_path(ltrim($photo->url, '/')));
            })
            ->sortBy(function ($photo) use ($ordre) {
                foreach ($ordre as $fin => $position) {
                    if (str_ends_with($photo->url, '-' . $fin . '.jpg')) {
                        return $position;
                    }
                }
                return 99;
            })
            ->values();
    }

    // Image du véhicule : vue extérieure dans la couleur choisie, sinon celle de la version, sinon celle du modèle
    public function image(?Option $couleur = null): string
    {
        $photo = $this->photosDisponibles()->first();
        if (!$photo) {
            return $this->modele->urlphoto;
        }

        if ($couleur) {
            $enCouleur = '/images/motorisations/couleurs/' . $couleur->slug() . '/' . basename($photo->url);
            if (file_exists(public_path(ltrim($enCouleur, '/')))) {
                return $enCouleur;
            }
        }

        return $photo->url;
    }
}
