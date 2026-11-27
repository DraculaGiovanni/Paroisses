<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('intentions_messe', function (Blueprint $table) {
            $table->string('reference_paiement', 40)->nullable()->after('preuve_chemin');
            $table->string('numero_payeur', 30)->nullable()->after('reference_paiement');
            $table->char('preuve_hash', 64)->nullable()->after('numero_payeur');

            $table->index(['paroisse_id', 'reference_paiement']);
            $table->index(['paroisse_id', 'preuve_hash']);
        });

        Schema::table('dons', function (Blueprint $table) {
            $table->string('reference_paiement', 40)->nullable()->after('preuve_chemin');
            $table->string('numero_payeur', 30)->nullable()->after('reference_paiement');
            $table->char('preuve_hash', 64)->nullable()->after('numero_payeur');

            $table->index(['paroisse_id', 'reference_paiement']);
            $table->index(['paroisse_id', 'preuve_hash']);
        });
    }

    public function down(): void
    {
        Schema::table('intentions_messe', function (Blueprint $table) {
            $table->dropIndex(['paroisse_id', 'reference_paiement']);
            $table->dropIndex(['paroisse_id', 'preuve_hash']);
            $table->dropColumn(['reference_paiement', 'numero_payeur', 'preuve_hash']);
        });

        Schema::table('dons', function (Blueprint $table) {
            $table->dropIndex(['paroisse_id', 'reference_paiement']);
            $table->dropIndex(['paroisse_id', 'preuve_hash']);
            $table->dropColumn(['reference_paiement', 'numero_payeur', 'preuve_hash']);
        });
    }
};
