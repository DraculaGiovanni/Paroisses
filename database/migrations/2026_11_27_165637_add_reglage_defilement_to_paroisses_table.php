<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paroisses', function (Blueprint $table) {
            // Défilement automatique des bannières : activé ou non, et durée de chaque image (secondes).
            $table->boolean('bannieres_defilement')->default(true)->after('banniere_position');
            $table->unsignedTinyInteger('bannieres_intervalle')->default(6)->after('bannieres_defilement');
        });
    }

    public function down(): void
    {
        Schema::table('paroisses', function (Blueprint $table) {
            $table->dropColumn(['bannieres_defilement', 'bannieres_intervalle']);
        });
    }
};
