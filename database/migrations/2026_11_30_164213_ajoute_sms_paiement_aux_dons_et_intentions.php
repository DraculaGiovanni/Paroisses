<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dons', function (Blueprint $table) {
            $table->text('sms_paiement')->nullable()->after('numero_payeur');
        });

        Schema::table('intentions_messe', function (Blueprint $table) {
            $table->text('sms_paiement')->nullable()->after('numero_payeur');
        });
    }

    public function down(): void
    {
        Schema::table('dons', function (Blueprint $table) {
            $table->dropColumn('sms_paiement');
        });

        Schema::table('intentions_messe', function (Blueprint $table) {
            $table->dropColumn('sms_paiement');
        });
    }
};
