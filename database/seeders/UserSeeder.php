<?php

namespace Database\Seeders;

use App\Models\Prefecture;
use App\Models\RattachementPrefecture;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function () {

            $prefectures = Prefecture::query()
                ->whereIn('nom', ['Mô', 'Tchaoudjo', 'Kozah', 'Agoé-Nyivé'])
                ->get()
                ->keyBy('nom');

            $creer = function (string $nom, string $tel, string $role, ?string $pref = null) use ($prefectures): User {

                $email = strtolower(str_replace(
                    [' ', 'é', 'è', 'ê', 'ë', 'à', 'â', 'ä', 'î', 'ï', 'ô', 'ö', 'ù', 'û', 'ü', 'ç'],
                    ['.', 'e', 'e', 'e', 'e', 'a', 'a', 'a', 'i', 'i', 'o', 'o', 'u', 'u', 'u', 'c'],
                    $nom
                ));
                $email = preg_replace('/[^a-z0-9.]/', '', $email) . '@gmail.com';

                $user = User::updateOrCreate(
                    ['telephone' => $tel],
                    [
                        'name'                  => $nom,
                        'email'                 => $email,
                        'password'              => Hash::make('password'),
                        'statut'                => true,
                        'telephone_verified_at' => now(),
                    ]
                );

                $user->syncRoles([$role]);

                if ($pref !== null) {
                    $prefecture = $prefectures->get($pref);

                    if (!$prefecture) {
                        throw new \RuntimeException("La préfecture \"{$pref}\" n’existe pas.");
                    }

                    RattachementPrefecture::updateOrCreate(
                        ['user_id' => $user->getKey()],
                        ['prefecture_id' => $prefecture->getKey(), 'statut' => 'actif', 'dateFin' => null]
                    );
                }

                return $user;
            };

            // Comptes principaux
            $creer('Koffi Mensah',   '90000001', 'Administrateur');
            $creer('Kodjo Agbeko',   '90000002', 'DPA', 'Mô');
            $creer('Kossi Amouzou',  '92222001', 'Superviseur', 'Mô');
            $creer('Komlan Adjeoda', '95555001', 'Agent', 'Mô');

            // Superviseurs
            foreach ([
                ['Abalo Kokou', '92222002', 'Mô'],
                ['Akakpo Mawuli', '92222003', 'Mô'],
                ['Agbo Komi', '92222004', 'Tchaoudjo'],
                ['Akouete Esso', '92222005', 'Tchaoudjo'],
                ['Ayite Sena', '92222006', 'Tchaoudjo'],
                ['Bawa Tchagnao', '92222007', 'Kozah'],
                ['Dodji Gnama', '92222008', 'Kozah'],
                ['Eklu Mawuko', '92222009', 'Kozah'],
                ['Essowè Tete', '92222010', 'Agoé-Nyivé'],
                ['Tchanile Komlan', '92222011', 'Agoé-Nyivé'],
            ] as [$nom, $tel, $pref]) {
                $creer($nom, $tel, 'Superviseur', $pref);
            }

            // Agents
            foreach ([
                ['Afi Eyram', '95555002', 'Mô'],
                ['Akouvi Mensah', '95555003', 'Mô'],
                ['Amegbor Kossi', '95555004', 'Mô'],
                ['Anani Kodjo', '95555005', 'Mô'],
                ['Atayi Mawuli', '95555006', 'Mô'],
                ['Ayélé Esso', '95555007', 'Mô'],
                ['Bèna Tchala', '95555008', 'Tchaoudjo'],
                ['Blaise Adjakpa', '95555009', 'Tchaoudjo'],
                ['Dodzi Koffi', '95555010', 'Tchaoudjo'],
                ['Edem Gnakade', '95555011', 'Tchaoudjo'],
                ['Eli Kpodar', '95555012', 'Tchaoudjo'],
                ['Essi Akossiwa', '95555013', 'Kozah'],
                ['Essowè Yawo', '95555014', 'Kozah'],
                ['Kokouvi Agbeko', '95555015', 'Kozah'],
                ['Komi Bawa', '95555016', 'Kozah'],
                ['Komlan Tchalla', '95555017', 'Kozah'],
                ['Kossi Adom', '95555018', 'Agoé-Nyivé'],
                ['Mawuko Tete', '95555019', 'Agoé-Nyivé'],
                ['Sena Agbenyo', '95555020', 'Agoé-Nyivé'],
                ['Yawovi Dossou', '95555021', 'Agoé-Nyivé'],
                ['Essi Kossi', '95555022', 'Agoé-Nyivé'],
            ] as [$nom, $tel, $pref]) {
                $creer($nom, $tel, 'Agent', $pref);
            }

            $this->command->info('Utilisateurs créés avec les rôles Spatie.');
        });
    }
}