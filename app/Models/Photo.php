<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Photo extends Model
{
    protected $table = 'db_SAE.photo';
    protected $primaryKey = 'idphoto';
    public $timestamps = false;

    // Garde les photos dont le nom contient la couleur (…-noir-1.jpg) ; s'il n'y en a pas, toutes les photos
    public static function deCouleur(Collection $photos, ?string $couleur): Collection
    {
        if (!$couleur) {
            return $photos->values();
        }
        $enCouleur = $photos->filter(fn ($p) => str_contains(basename($p->url), '-' . Str::slug($couleur) . '-'));

        return ($enCouleur->isNotEmpty() ? $enCouleur : $photos)->values();
    }

    // Photos d'accessoires dont le fichier existe vraiment, rangées par accessoire
    public static function desAccessoires($idsAccessoires): Collection
    {
        return static::whereIn('idaccessoire', $idsAccessoires)->orderBy('url')->get()
            ->filter(fn ($p) => file_exists(public_path(ltrim($p->url, '/'))))
            ->groupBy('idaccessoire');
    }
}
