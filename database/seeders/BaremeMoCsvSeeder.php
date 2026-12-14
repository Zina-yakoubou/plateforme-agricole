<?php

namespace Database\Seeders;

use App\Models\BaremeAgronomique;
use App\Models\Culture;
use App\Models\Intrant;
use App\Models\Prefecture;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BaremeMoCsvSeeder extends Seeder
{
    private const FICHIER    = 'seeders/data/bareme_intrants_mo.csv'; // relatif à database/
    private const PREFECTURE = 'Mô';
    private const RIZ        = 'pluvial';   // 'pluvial' ou 'bas-fond' (si une seule culture « Riz » existe)
    private const ECRASER    = false;       // true = remplace aussi les barèmes déjà existants
    private const SIMULATION = true;        // true = rien n'est enregistré, le tableau s'affiche seulement

    public function run(): void
    {
        $chemin = database_path(self::FICHIER);

        if (! is_file($chemin)) {
            $this->command->error("Fichier introuvable : {$chemin}");
            return;
        }

        $prefecture = Prefecture::all()
            ->first(fn ($p) => $this->norm($p->nom) === $this->norm(self::PREFECTURE));

        if (! $prefecture) {
            $this->command->error('Préfecture introuvable : ' . self::PREFECTURE);
            return;
        }

        $cultures = Culture::all()->keyBy(fn ($c) => $this->norm($c->nomCulture));
        $intrants = Intrant::all()->keyBy(fn ($i) => $this->norm($i->nom));

        $rapport = [];
        $crees = $maj = $ignores = 0;

        $f = fopen($chemin, 'r');
        fgetcsv($f, 0, ';'); // en-tête

        DB::beginTransaction();

        try {
            while (($l = fgetcsv($f, 0, ';')) !== false) {
                if (count($l) < 8) {
                    continue;
                }

                // colonnes : campagne;region;culture;intrant;type_intrant;unite;quantite_par_ha;statut;...
                [, , $nomCulture, $nomIntrant, , $unite, $dose] = $l;
                $dose     = (float) str_replace(',', '.', $dose);
                $nCulture = $this->norm($nomCulture);
                $culture  = $cultures->get($nCulture);

                if (! $culture && str_starts_with($nCulture, 'riz') && $cultures->has('riz')) {
                    $variante = str_contains($nCulture, 'pluvial') ? 'pluvial' : 'bas-fond';
                    if ($variante !== self::RIZ) {
                        $rapport[] = [$nomCulture, $nomIntrant, $dose, 'ignoré (autre variante du riz)'];
                        $ignores++;
                        continue;
                    }
                    $culture = $cultures->get('riz');
                }

                if (! $culture) {
                    $rapport[] = [$nomCulture, $nomIntrant, $dose, 'CULTURE INTROUVABLE'];
                    $ignores++;
                    continue;
                }

                [$intrant, $raison] = $this->trouverIntrant($nomIntrant, $intrants, $this->norm($culture->nomCulture));

                if (! $intrant) {
                    $rapport[] = [$nomCulture, $nomIntrant, $dose, 'INTRANT : ' . $raison];
                    $ignores++;
                    continue;
                }

                $cle = [
                    'prefecture_id' => $prefecture->getKey(),
                    'culture_id'    => $culture->getKey(),
                    'intrant_id'    => $intrant->getKey(),
                ];
                $existant = BaremeAgronomique::where($cle)->first();

                if ($existant && ! self::ECRASER) {
                    $rapport[] = [$culture->nomCulture, $intrant->nom, $dose, 'déjà existant, conservé'];
                    $ignores++;
                    continue;
                }

                BaremeAgronomique::updateOrCreate($cle, [
                    'dose_par_hectare' => $dose,
                    'unite'            => $unite . '/ha',
                    'est_actif'        => true,
                    // plafond_max_producteur non touché : aucune valeur officielle
                ]);

                DB::table('referentiel_culture_intrants')->updateOrInsert(
                    ['culture_id' => $culture->getKey(), 'intrant_id' => $intrant->getKey()],
                    []
                );

                $rapport[] = [$culture->nomCulture, $intrant->nom, $dose, $existant ? 'mis à jour' : 'créé'];
                $existant ? $maj++ : $crees++;
            }

            self::SIMULATION ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($f);
            throw $e;
        }

        fclose($f);

        $this->command->table(['Culture', 'Intrant', 'Dose/ha', 'Résultat'], $rapport);
        $this->command->info(
            (self::SIMULATION ? '[SIMULATION, rien enregistré] ' : '')
            . "Créés : {$crees} | Mis à jour : {$maj} | Ignorés : {$ignores}"
        );
    }

    private function trouverIntrant(string $nom, $intrants, string $nCulture): array
    {
        $n = $this->norm($nom);

        if ($intrants->has($n)) {
            return [$intrants->get($n), null];
        }

        $mot = match (true) {
            str_contains($n, 'npk')            => 'npk',
            str_contains($n, 'uree')           => 'uree',
            str_contains($n, 'superphosphate') => 'superphosphate',
            str_contains($n, 'semence')        => 'semence',
            str_contains($n, 'bouture')        => 'bouture',
            default                            => $n,
        };

        $trouves = $intrants->filter(fn ($i, $k) => str_contains($k, $mot));

        if ($trouves->count() > 1) {
            $trouves = $trouves->filter(fn ($i, $k) => str_contains($k, $nCulture));
        }

        if ($trouves->count() === 1) {
            return [$trouves->first(), null];
        }

        return [null, $trouves->count() > 1 ? 'plusieurs intrants possibles' : 'introuvable'];
    }

    private function norm(string $s): string
    {
        $s = mb_strtolower(trim($s));
        $s = strtr($s, [
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'û' => 'u', 'ù' => 'u',
            'ü' => 'u', 'ç' => 'c',
        ]);

        return preg_replace('/[^a-z0-9]/', '', $s);
    }
}