<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_activites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 100);
            $table->string('description');
            $table->string('sujet_type')->nullable();
            $table->unsignedBigInteger('sujet_id')->nullable();
            $table->json('donnees')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['sujet_type', 'sujet_id']);
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_activites');
    }
};
