<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paroisse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cause_don_id')->constrained('causes_don')->cascadeOnDelete();
            $table->unsignedInteger('montant');
            $table->boolean('anonyme')->default(false);
            $table->string('nom_donateur', 100)->nullable();
            $table->string('moyen_paiement', 20)->nullable();
            $table->string('preuve_chemin')->nullable();
            $table->string('statut', 20)->default('en_attente');
            $table->timestamp('verifie_le')->nullable();
            $table->foreignId('verifie_par')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motif_refus', 200)->nullable();
            $table->timestamps();

            $table->index(['paroisse_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dons');
    }
};
