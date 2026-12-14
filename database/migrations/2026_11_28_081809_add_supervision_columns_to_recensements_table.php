<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recensements', function (Blueprint $table) {
            if (! Schema::hasColumn('recensements', 'motifRejet')) {
                $table->text('motifRejet')->nullable();
            }

            if (! Schema::hasColumn('recensements', 'dateValidation')) {
                $table->timestamp('dateValidation')->nullable();
            }

            if (! Schema::hasColumn('recensements', 'envoye_par_id')) {
                $table->unsignedBigInteger('envoye_par_id')->nullable();
            }

            if (! Schema::hasColumn('recensements', 'dateEnvoi')) {
                $table->timestamp('dateEnvoi')->nullable();
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE recensements
                MODIFY COLUMN statut ENUM(
                    'brouillon',
                    'en_cours',
                    'termine',
                    'a_corriger',
                    'valide',
                    'envoye'
                ) NOT NULL DEFAULT 'brouillon'
            ");
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::table('recensements')
                ->whereNull('statut')
                ->update(['statut' => 'brouillon']);
        }
    }

    public function down(): void
    {
        Schema::table('recensements', function (Blueprint $table) {
            foreach (['motifRejet', 'dateValidation', 'envoye_par_id', 'dateEnvoi'] as $col) {
                if (Schema::hasColumn('recensements', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};