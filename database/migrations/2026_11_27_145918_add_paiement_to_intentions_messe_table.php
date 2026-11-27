<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('intentions_messe', function (Blueprint $table) {
            $table->string('intention', 1000)->change();
            $table->unsignedInteger('montant')->nullable()->after('intention');
            $table->string('paiement_statut', 20)->default('non_requis')->after('montant');
            $table->string('preuve_chemin')->nullable()->after('paiement_statut');
            $table->timestamp('preuve_envoyee_le')->nullable()->after('preuve_chemin');
            $table->timestamp('paiement_verifie_le')->nullable()->after('preuve_envoyee_le');
            $table->foreignId('paiement_verifie_par')->nullable()->after('paiement_verifie_le')->constrained('users')->nullOnDelete();
            $table->string('paiement_motif_refus', 200)->nullable()->after('paiement_verifie_par');
        });
    }

    public function down(): void
    {
        Schema::table('intentions_messe', function (Blueprint $table) {
            $table->dropConstrainedForeignId('paiement_verifie_par');
            $table->dropColumn(['montant', 'paiement_statut', 'preuve_chemin', 'preuve_envoyee_le', 'paiement_verifie_le', 'paiement_motif_refus']);
            $table->string('intention', 300)->change();
        });
    }
};
