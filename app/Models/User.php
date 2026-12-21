<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use Notifiable;
    use HasRoles;

    protected $fillable = [
        'name',
        'email',
        'telephone',
        'password',
        'statut',
        'telephone_verified_at',
    ];

    // hidden, casts, relations : inchangés (sans la relation role())

    public function isAdmin(): bool       { return $this->hasRole('Administrateur'); }
    public function isDpa(): bool         { return $this->hasRole('DPA'); }
    public function isSuperviseur(): bool { return $this->hasRole('Superviseur'); }
    public function isAgent(): bool       { return $this->hasRole('Agent'); }
}