<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rendez_vous', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('paroisse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('creneau_id')->nullable()->constrained('creneaux')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('date_rdv');
            $table->string('heure_debut', 5);
            $table->string('heure_fin', 5)->nullable();
            $table->string('motif', 500)->nullable();
            $table->string('statut', 25)->default('en_attente');
            $table->foreignId('traitee_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('date_traitement')->nullable();
            $table->string('motif_refus', 200)->nullable();
            $table->timestamps();

            $table->index(['paroisse_id', 'creneau_id', 'date_rdv', 'statut']);
            $table->index(['paroisse_id', 'user_id', 'created_at']);
            $table->index(['paroisse_id', 'date_rdv']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rendez_vous');
    }
};
