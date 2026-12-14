<?php

namespace Database\Seeders;

use App\Models\Affectation;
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

class Campagne2026MoSotoubouaSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            // 1. Campagne active 2026
            $campagne = CampagneRecensement::firstOrCreate(
                ['codeCampagne' => 'CAMP-2026-MOSOT'],
                [
                    'libelle'           => 'Campagne Recensement 2026 - Mô (Djarkpanga, Saïboudè) & Sotouboua',
                    'objectifs'         => 'Recensement agricole, suivi des exploitations et évaluation des besoins en intrants.',
                    'resultatsAttendus' => 'Identification précise des ménages agricoles et des parcelles à Djarkpanga, Saïboudè et Sotouboua.',
                    'portee'            => 'prefectorale',
                    'dateDebut'         => now()->toDateString(),
                    'dateFin'           => now()->addMonths(3)->toDateString(),
                    'statut'            => 'active',
                ]
            );

            $prefMo       = Prefecture::whereIn('nom', ['Mô', 'Mo'])->orWhere('nom', 'like', '%Mô%')->first();
            $prefSotoubou = Prefecture::where('nom', 'like', '%Sotouboua%')->first();

            if (! $prefMo || ! $prefSotoubou) {
                $this->command?->error('Préfecture de Mô ou de Sotouboua introuvable.');
                return;
            }

            // 2. Zones de campagne
            foreach ([$prefMo, $prefSotoubou] as $pref) {
                CampagneZone::firstOrCreate(
                    [
                        'campagne_id'   => $campagne->idCampagne,
                        'prefecture_id' => $pref->idPrefecture,
                    ],
                    [
                        'dateDebut' => $campagne->dateDebut,
                        'dateFin'   => $campagne->dateFin,
                        'statut'    => 'active',
                    ]
                );
            }

            // 3. Utilisateur Afi Eyram (95555002) et son équipe
            $afi = User::where('telephone', '95555002')->first();

            if (! $afi) {
                $this->command?->error('Afi Eyram (95555002) introuvable. Lancez d’abord UserSeeder.');
                return;
            }

            $equipeAfi = Equipe::whereHas('membres', fn ($q) => $q->where('users.id', $afi->id))
                ->orderBy('idEquipe')
                ->first();

            if (! $equipeAfi) {
                $superviseurAfi = User::where('telephone', '92222001')->first() ?? $afi;

                $equipeAfi = Equipe::create([
                    'reference'      => 'EQ-MO-AFI',
                    'nom'            => 'Équipe Mô (Afi Eyram)',
                    'superviseur_id' => $superviseurAfi->getKey(),
                    'statut'         => 'active',
                ]);

                $equipeAfi->membres()->syncWithoutDetaching([$afi->id]);
            }

            // 4. Villages ciblés dans Mô (cantons de Djarkpanga et Saïboudè)
            $villagesMoCibles = Village::whereHas('canton', function ($q) use ($prefMo) {
                $q->whereHas('commune', fn ($c) => $c->where('prefecture_id', $prefMo->idPrefecture))
                  ->whereIn('nom', ['Djarkpanga', 'Saïboudè', 'Saiboude']);
            })->get();

            // Sotouboua : TOUTE la préfecture
            $villagesSotouboua = Village::whereHas(
                    'canton.commune.prefecture',
                    fn ($q) => $q->where('idPrefecture', $prefSotoubou->idPrefecture)
                )
                ->get();

            $superviseurSot = User::where('telephone', '92222004')->first()
                ?? User::where('telephone', '92222002')->first()
                ?? $afi;

            $agentSot = User::where('telephone', '95555008')->first()
                ?? User::where('id', '!=', $afi->id)->first()
                ?? $afi;

            $equipeSotoubou = Equipe::firstOrCreate(
                ['reference' => 'EQ-SOT-GLOBAL'],
                [
                    'nom'            => 'Équipe Collecte Sotouboua',
                    'superviseur_id' => $superviseurSot->getKey(),
                    'statut'         => 'active',
                ]
            );
            $equipeSotoubou->membres()->syncWithoutDetaching([$agentSot->id]);

            $cultureId = DB::table('cultures')->orderBy('idCulture')->value('idCulture');

            // Dernier numéro de maison calculé en numérique
            $numeroMaison = (int) DB::table('maisons')
                ->selectRaw('MAX(CAST(numeroMaison AS INTEGER)) as max_num')
                ->value('max_num');

            // Cycle de statuts pour valider l'envoi agent -> superviseur et le verrouillage
            $statutsCycle = ['en_cours', 'pret_a_soumettre', 'a_corriger', 'valide'];

            // Génération de la collecte
            $genererCollecte = function (
                $villages,
                Equipe $equipe,
                int $agentId,
                string $prefixeRef
            ) use ($campagne, $cultureId, &$numeroMaison, $statutsCycle) {

                foreach ($villages as $village) {

                    $affectation = Affectation::firstOrCreate(
                        [
                            'campagne_id' => $campagne->idCampagne,
                            'equipe_id'   => $equipe->getKey(),
                            'village_id'  => $village->idVillage,
                        ],
                        [
                            'reference' => strtoupper($prefixeRef) . '-C' . $campagne->idCampagne . '-V' . $village->idVillage,
                            'dateDebut' => $campagne->dateDebut,
                            'dateFin'   => $campagne->dateFin,
                            'statut'    => 'active',
                        ]
                    );

                    foreach ($statutsCycle as $index => $statutFiche) {
                        $i = $index + 1;
                        $numeroMaison++;

                        $maison = Maison::create([
                            'numeroMaison' => $numeroMaison,
                            'village_id'   => $village->idVillage,
                            'uid'          => (string) Str::uuid(),
                        ]);

                        $recensement = Recensement::create([
                            'uid'                      => (string) Str::uuid(),
                            'campagne_id'              => $campagne->idCampagne,
                            'affectation_id'           => $affectation->getKey(),
                            'agent_id'                 => $agentId,
                            'maison_id'                => $maison->getKey(),
                            'statut'                   => $statutFiche,
                            'motifRejet'               => $statutFiche === 'a_corriger' ? 'Information parcelle incomplète.' : null,
                            'dateValidation'           => $statutFiche === 'valide' ? now() : null,
                            'validateur_id'            => $statutFiche === 'valide' ? $equipe->superviseur_id : null,
                            'dateDerniereModification' => now(),
                        ]);

                        $menage = Menage::create([
                            'recensement_id'      => $recensement->getKey(),
                            'numeroMenage'        => $i,
                            'nomChef'             => 'Kpatcha',
                            'prenomChef'          => 'Koffi ' . $i,
                            'sexeChef'            => 'M',
                            'nombreHommes'        => 2,
                            'nombreFemmes'        => 2,
                            'nombreGarcons'       => 1,
                            'nombreFilles'        => 1,
                            'possedeExploitation' => true,
                            'uid'                 => (string) Str::uuid(),
                        ]);

                        $exploitant = Exploitant::create([
                            'menage_id' => $menage->getKey(),
                            'nom'       => 'Kpatcha',
                            'prenom'    => 'Koffi ' . $i,
                            'sexe'      => 'M',
                            'telephone' => sprintf('98%06d', $menage->getKey()),
                            'uid'       => (string) Str::uuid(),
                        ]);

                        $exploitationId = DB::table('exploitations')->insertGetId([
                            'uid'                => (string) Str::uuid(),
                            'exploitant_id'      => $exploitant->getKey(),
                            'typeExploitation'   => 'agricole',
                            'statutJuridique'    => 'individuelle',
                            'activitePrincipale' => 'culture_vivriere',
                            'created_at'         => now(),
                            'updated_at'         => now(),
                        ]);

                        $superficie = 1.5 + ($i * 0.5);

                        $parcelleId = DB::table('parcelles')->insertGetId([
                            'uid'             => (string) Str::uuid(),
                            'exploitation_id' => $exploitationId,
                            'numeroParcelle'  => sprintf('P-%03d', $i),
                            'superficie'      => $superficie,
                            'statutParcelle'  => 'exploitee',
                            'modeFaireValoir' => 'proprietaire',
                            'modeIrrigation'  => 'pluvial',
                            'presenceArbres'  => false,
                            'created_at'      => now(),
                            'updated_at'      => now(),
                        ]);

                        if ($cultureId) {
                            DB::table('cultures_parcelles')->insert([
                                'uid'                => (string) Str::uuid(),
                                'parcelle_id'        => $parcelleId,
                                'culture_id'         => $cultureId,
                                'modeCulture'        => 'principale',
                                'superficieCultivee' => $superficie,
                                'irriguee'           => false,
                                'etatCulture'        => 'croissance',
                                'created_at'         => now(),
                                'updated_at'         => now(),
                            ]);
                        }
                    }
                }
            };

            // Collecte Djarkpanga & Saïboudè avec Afi Eyram
            $genererCollecte($villagesMoCibles, $equipeAfi, $afi->id, 'AFF-MO-AFI');

            // Collecte de toute la préfecture de Sotouboua
            $genererCollecte($villagesSotouboua, $equipeSotoubou, $agentSot->id, 'AFF-SOT');

            $this->command?->info('Seeder Campagne 2026 exécuté avec succès.');
        });
    }
}