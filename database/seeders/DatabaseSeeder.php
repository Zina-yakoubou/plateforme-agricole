<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

       /* User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);*/

         $this->call([
            RolePermissionSeeder::class,
            StructureSeeder::class,
            ZoneSeeder::class,
            UserSeeder::class,
            CampagneRecensementSeeder::class,
            CampagneZoneSeeder::class,
            RecensementMockSeeder::class, // <--- Ajout ici pour peupler les données de test

            QuestionnaireSeeder::class, // Insère questionnaires + pivot
            CampagnePlanificationSeeder::class,
            PlanificationActiviteSeeder::class,
            IntrantSeeder::class,
            CultureSeeder::class,

            CultureIntrantSeeder::class,
            EquipesChaineAgricoleSeeder::class,
            CollecteIntrantsSeeder::class,
            BaremeMoCsvSeeder::class,
            Campagne2026MoSotoubouaSeeder::class,

            //DirecteurPrefectureSeeder::class,
            //AffectationSeeder::class,


        ]);
    }
}
