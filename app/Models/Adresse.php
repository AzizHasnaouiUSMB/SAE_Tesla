<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Adresse extends Model
{
    protected $table = 'db_SAE.adresse';
    protected $primaryKey = 'idadresse';
    public $timestamps = false;

    public function pays(): BelongsTo
    {
        return $this->belongsTo(Pays::class, 'idpays', 'idpays');
    }

    public function typeAdresse(): BelongsTo
    {
        return $this->belongsTo(TypeAdresse::class, 'idtypeadresse', 'idtypeadresse');
    }
}
