<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ControleQualite extends Model
{
    protected $table = 'controles_qualite';

    protected $fillable = [
        'recensement_id',
        'superviseur_id',
        'statut',
        'observations',
        'dateControle',
        'dateValidation',
    ];

    protected $casts = [
        'dateControle' => 'datetime',
        'dateValidation' => 'datetime',
    ];

    public function recensement(): BelongsTo
    {
        return $this->belongsTo(
            Recensement::class,
            'recensement_id',
            'idRecensement'
        );
    }

    public function superviseur(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'superviseur_id'
        );
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(
            LigneControleQualite::class,
            'controle_qualite_id'
        );
    }
}
