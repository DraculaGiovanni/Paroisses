<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demandes_sacrement', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paroisse_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('nom_demandeur', 100);
            $table->string('telephone', 30);
            $table->string('nom_concerne', 100)->nullable();
            $table->date('date_souhaitee')->nullable();
            $table->string('message', 1000)->nullable();
            $table->string('statut', 20)->default('recue');
            $table->date('date_programmee')->nullable();
            $table->string('motif_refus', 200)->nullable();
            $table->foreignId('traitee_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['paroisse_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demandes_sacrement');
    }
};
