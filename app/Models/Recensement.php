<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Recensement extends Model
{
    protected $primaryKey = 'idRecensement';

    protected $fillable = [
        'uid',
        'campagne_id',
        'affectation_id',
        'agent_id',
        'maison_id',
        'statut',
        'dateDebut',
        'dateDerniereModification',
        'dateTerminaison',
        'validateur_id',
        'dateValidation',
        'motifRejet',
        'envoye_par_id',
        'dateEnvoi',
        'observations',
    ];

    protected $casts = [
        'dateDebut' => 'datetime',
        'dateDerniereModification' => 'datetime',
        'dateTerminaison' => 'datetime',
        'dateValidation' => 'datetime',
        'dateEnvoi' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Campagne
    |--------------------------------------------------------------------------
    */

    public function campagne(): BelongsTo
    {
        return $this->belongsTo(
            CampagneRecensement::class,
            'campagne_id',
            'idCampagne'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Affectation
    |--------------------------------------------------------------------------
    */

    public function affectation(): BelongsTo
    {
        return $this->belongsTo(
            Affectation::class,
            'affectation_id',
            'idAffectation'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Agent ayant effectué le recensement
    |--------------------------------------------------------------------------
    */

    public function agent(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'agent_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Maison recensée
    |--------------------------------------------------------------------------
    */

    public function maison(): BelongsTo
    {
        return $this->belongsTo(
            Maison::class,
            'maison_id',
            'idMaison'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ménages du recensement
    |--------------------------------------------------------------------------
    */

    public function menages(): HasMany
    {
        return $this->hasMany(
            Menage::class,
            'recensement_id',
            'idRecensement'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Utilisateur ayant validé
    |--------------------------------------------------------------------------
    */

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'validateur_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Utilisateur ayant effectué l'envoi / transmission
    |--------------------------------------------------------------------------
    */

    public function expediteur(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'envoye_par_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Contrôle qualité rattaché
    |--------------------------------------------------------------------------
    */

    public function controleQualite(): HasOne
    {
        return $this->hasOne(
            ControleQualite::class,
            'recensement_id',
            'idRecensement'
        );
    }


        public function estModifiable(): bool
    {
        $campagne = $this->relationLoaded('campagne') ? $this->campagne : $this->campagne()->first();

        if ($campagne && isset($campagne->statut) && $campagne->statut !== 'active') {
            return false;
        }

        return ! in_array($this->statut, ['valide', 'envoye'], true);
    }
}