<?php

namespace App\Providers;

use App\Models\Parametre;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (! Schema::hasTable('parametres')) {
            return;
        }

        $nomApp = Parametre::valeur('general.nom_application', config('app.name'));
        $organisme = Parametre::valeur('general.organisme', 'Préfecture de Mô');
        $delaiRetard = (int) Parametre::valeur('recensement.delai_retard_jours', 7);
        $dureeSession = (int) Parametre::valeur('securite.duree_session_minutes', 120);

        config([
            'app.name' => $nomApp,
            'session.lifetime' => $dureeSession,
        ]);

        View::share('appNom', $nomApp);
        View::share('appOrganisme', $organisme);
        View::share('delaiRetardJours', $delaiRetard);
    }
}
