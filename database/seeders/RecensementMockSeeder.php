<?php

namespace Database\Seeders;

use App\Models\Affectation;
use App\Models\CampagneDeploiement;
use App\Models\CampagneRecensement;
use App\Models\CampagneZone;
use App\Models\Equipe;
use App\Models\Exploitant;
use App\Models\Maison;
use App\Models\Menage;
use App\Models\Prefecture;
use App\Models\Recensement;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RecensementMockSeeder extends Seeder
{
    /**
     * Groupes de démonstration de la préfecture de Mô.
     */
    private const GROUPES = [
        [
            'reference' => 'EQ-MO-01',
            'nom' => 'Équipe Mô A',
            'superviseur' => '92222001',
            'agents' => [
                '95555002',
                '95555001',
                '95555003',
            ],
        ],
        [
            'reference' => 'EQ-MO-02',
            'nom' => 'Équipe Mô B',
            'superviseur' => '92222001',
            'agents' => [
                '95555002',
                '95555004',
            ],
        ],
        [
            'reference' => 'EQ-MO-03',
            'nom' => 'Équipe Mô C',
            'superviseur' => '92222002',
            'agents' => [
                '95555005',
                '95555006',
            ],
        ],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {

            /*
             * 1. Vérification de la préfecture.
             */
            $prefecture = Prefecture::query()
                ->whereIn('nom', ['Mô', 'Mo'])
                ->first()
                ?? Prefecture::query()
                    ->where('nom', 'like', '%Mô%')
                    ->first();

            if (!$prefecture) {
                $this->command?->error(
                    'Préfecture de Mô introuvable.'
                );
                return;
            }

            $prefectureId = $prefecture->idPrefecture;

            /*
             * 2. Récupération des villages de Mô.
             */
            $villages = Village::query()
                ->whereHas(
                    'canton.commune.prefecture',
                    fn ($q) => $q->where(
                        'idPrefecture',
                        $prefectureId
                    )
                )
                ->orderBy('idVillage')
                ->get()
                ->values();

            if ($villages->isEmpty()) {
                $this->command?->error(
                    'Aucun village rattaché à la préfecture de Mô.'
                );
                return;
            }

            /*
             * 3. Récupération des campagnes disponibles.
             */
            $campagnes = CampagneRecensement::query()
                ->whereIn('statut', ['active', 'cloturee'])
                ->orderBy('idCampagne')
                ->get();

            if ($campagnes->isEmpty()) {
                $this->command?->error(
                    'Aucune campagne active ou clôturée disponible.'
                );
                return;
            }

            /*
             * 4. Vérification de tous les utilisateurs
             * avant de commencer les créations.
             */
            $groupesValides = [];

            foreach (self::GROUPES as $groupe) {

                $superviseur = User::query()
                    ->where('telephone', $groupe['superviseur'])
                    ->first();

                $agentsParTelephone = User::query()
                    ->whereIn('telephone', $groupe['agents'])
                    ->get()
                    ->keyBy('telephone');

                $membres = collect($groupe['agents'])
                    ->map(
                        fn ($tel) => $agentsParTelephone->get($tel)
                    )
                    ->filter()
                    ->values();

                if (
                    !$superviseur ||
                    $membres->count() !== count($groupe['agents'])
                ) {
                    $this->command?->error(
                        "Utilisateurs manquants pour {$groupe['nom']}. "
                        . 'Lance d’abord UserSeeder.'
                    );
                    return;
                }

                $groupesValides[] = [
                    'configuration' => $groupe,
                    'superviseur' => $superviseur,
                    'membres' => $membres,
                ];
            }

            /*
             * 5. Création ou mise à jour des équipes.
             */
            $equipes = [];

            foreach ($groupesValides as $groupeValide) {

                $configuration = $groupeValide['configuration'];
                $superviseur = $groupeValide['superviseur'];
                $membres = $groupeValide['membres'];

                $equipe = Equipe::query()->updateOrCreate(
                    [
                        'reference' => $configuration['reference'],
                    ],
                    [
                        'nom' => $configuration['nom'],
                        'superviseur_id' => $superviseur->getKey(),
                        'statut' => 'active',
                    ]
                );

                $equipe->membres()->syncWithoutDetaching(
                    $membres->pluck('id')->all()
                );

                $equipes[] = [
                    'equipe' => $equipe,
                    'membres' => $membres,
                ];
            }

            /*
             * 6. Initialisation des compteurs.
             */
            $totalZones = 0;
            $totalDeploiements = 0;
            $totalAffectations = 0;
            $totalRecensements = 0;
            $totalMenages = 0;
            $totalExploitants = 0;
            $totalMaisons = 0;

            /*
             * 7. Création de la chaîne de données :
             *
             * Campagne
             *    → Zone
             *    → Déploiement
             *    → Affectation
             *    → Maison
             *    → Recensement
             *    → Ménage
             *    → Exploitant
             */
            foreach ($campagnes as $campagne) {

                /*
                 * 7.1 Zone de campagne.
                 */
                $zone = CampagneZone::firstOrCreate(
                    [
                        'campagne_id' => $campagne->idCampagne,
                        'prefecture_id' => $prefectureId,
                    ],
                    [
                        'dateDebut' => $campagne->dateDebut,
                        'dateFin' => $campagne->dateFin,
                        'statut' => $campagne->statut,
                    ]
                );

                if ($zone->wasRecentlyCreated) {
                    $totalZones++;
                }

                /*
                 * 7.2 Déploiement préfectoral.
                 */
                $cloturee = $campagne->statut === 'cloturee';

                $deploiement = CampagneDeploiement::firstOrCreate(
                    [
                        'campagne_id' => $campagne->idCampagne,
                        'prefecture_id' => $prefectureId,
                    ],
                    [
                        'statut' => $cloturee ? 'recue' : 'notifiee',
                        'dateReception' => $cloturee
                            ? $campagne->dateFin
                            : null,
                    ]
                );

                if ($deploiement->wasRecentlyCreated) {
                    $totalDeploiements++;
                }

                /*
                 * Une campagne clôturée doit avoir
                 * un déploiement marqué comme reçu.
                 */
                if (
                    $cloturee &&
                    $deploiement->statut !== 'recue'
                ) {
                    DB::table('campagne_deploiements')
                        ->where(
                            'idDeploiement',
                            $deploiement->getKey()
                        )
                        ->update([
                            'statut' => 'recue',
                            'dateReception' => $campagne->dateFin,
                        ]);
                }

                /*
                 * 7.3 Affectation des équipes aux villages.
                 *
                 * Équipe A → premier village
                 * Équipe B → deuxième village
                 * Équipe C → troisième village
                 */
                foreach ($equipes as $index => $groupe) {

                    $village = $villages->get($index);

                    if (!$village) {
                        continue;
                    }

                    $equipe = $groupe['equipe'];
                    $membres = $groupe['membres'];

                    /*
                     * Création ou récupération de l'affectation.
                     */
                    $affectation = Affectation::query()
                        ->where('campagne_id', $campagne->idCampagne)
                        ->where('equipe_id', $equipe->getKey())
                        ->where('village_id', $village->getKey())
                        ->first();

                    if (!$affectation) {

                        $affectation = Affectation::create([
                            'reference' => sprintf(
                                'AFF-MOCK-%04d-%04d',
                                $campagne->idCampagne,
                                $village->getKey()
                            ),
                            'campagne_id' => $campagne->idCampagne,
                            'equipe_id' => $equipe->getKey(),
                            'village_id' => $village->getKey(),
                            'dateDebut' => $campagne->dateDebut,
                            'dateFin' => $campagne->dateFin,
                            'statut' => $cloturee
                                ? 'terminee'
                                : 'active',
                            'observations' => 'Affectation de démonstration',
                        ]);

                        $totalAffectations++;
                    }

                    /*
                     * 7.4 Récupération ou création des maisons.
                     *
                     * Trois maisons de démonstration par village.
                     * Le numéro reste unique dans toute la table,
                     * conformément à la logique de ton code actuel.
                     */
                    $maisonsDuVillage = Maison::query()
                        ->where('village_id', $village->getKey())
                        ->orderBy('numeroMaison')
                        ->get();

                    for ($numero = 1; $numero <= 3; $numero++) {

                        if ($maisonsDuVillage->count() >= $numero) {

                            $maison = $maisonsDuVillage->get(
                                $numero - 1
                            );

                        } else {

                            $dernierNumero = (int) Maison::query()
                                ->max('numeroMaison');

                            $maison = Maison::create([
                                'numeroMaison' => $dernierNumero + 1,
                                'village_id' => $village->getKey(),
                                'uid' => (string) Str::uuid(),
                            ]);

                            $maisonsDuVillage->push($maison);

                            $totalMaisons++;
                        }

                        /*
                         * 7.5 Choix de l'agent recenseur.
                         *
                         * Les agents se relaient entre les maisons.
                         */
                        $agent = $membres->get(
                            ($numero - 1) % $membres->count()
                        );

                        /*
                         * 7.6 Recherche du recensement existant.
                         */
                        $recensement = Recensement::query()
                            ->where('campagne_id', $campagne->idCampagne)
                            ->where('maison_id', $maison->getKey())
                            ->first();

                        if (!$recensement) {

                            $recensement = Recensement::create([
                                'uid' => (string) Str::uuid(),
                                'campagne_id' => $campagne->idCampagne,
                                'affectation_id' => $affectation->getKey(),
                                'agent_id' => $agent->id,
                                'maison_id' => $maison->getKey(),
                                'statut' => $cloturee
                                    ? 'termine'
                                    : (
                                        $numero === 1
                                            ? 'en_cours'
                                            : 'termine'
                                    ),
                                'dateDerniereModification' => now(),
                            ]);

                            $totalRecensements++;
                        }

                        /*
                         * 7.7 Vérification du ménage.
                         */
                        $menageExiste = Menage::query()
                            ->where(
                                'recensement_id',
                                $recensement->getKey()
                            )
                            ->exists();

                        if ($menageExiste) {
                            continue;
                        }

                        /*
                         * 7.8 Création du ménage.
                         */
                        $menage = Menage::create([
                            'recensement_id' => $recensement->getKey(),
                            'numeroMenage' => $numero,
                            'nomChef' => 'Kossi',
                            'prenomChef' => 'Mensah ' . $numero,
                            'sexeChef' => 'M',
                            'nombreHommes' => 2,
                            'nombreFemmes' => 3,
                            'nombreGarcons' => 1,
                            'nombreFilles' => 2,
                            'possedeExploitation' => true,
                            'uid' => (string) Str::uuid(),
                        ]);

                        $totalMenages++;

                        /*
                         * 7.9 Création de l'exploitant.
                         */
                        Exploitant::create([
                            'menage_id' => $menage->getKey(),
                            'nom' => 'Kossi',
                            'prenom' => 'Mensah ' . $numero,
                            'sexe' => 'M',
                            'telephone' => sprintf(
                                '991%05d',
                                $menage->getKey()
                            ),
                            'uid' => (string) Str::uuid(),
                        ]);

                        $totalExploitants++;
                    }
                }
            }

            /*
             * 8. Résumé de l'exécution.
             */
            $this->command?->info('Seeding terminé.');
            $this->command?->info(
                'Préfecture : ' . $prefecture->nom
            );
            $this->command?->info(
                'Équipes de test : ' . count($equipes)
            );
            $this->command?->info(
                "Nouvelles zones : {$totalZones}"
            );
            $this->command?->info(
                "Nouveaux déploiements : {$totalDeploiements}"
            );
            $this->command?->info(
                "Nouvelles maisons : {$totalMaisons}"
            );
            $this->command?->info(
                "Nouvelles affectations : {$totalAffectations}"
            );
            $this->command?->info(
                "Nouveaux recensements : {$totalRecensements}"
            );
            $this->command?->info(
                "Nouveaux ménages : {$totalMenages}"
            );
            $this->command?->info(
                "Nouveaux exploitants : {$totalExploitants}"
            );
        });
    }
}
