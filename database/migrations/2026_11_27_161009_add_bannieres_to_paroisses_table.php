<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paroisses', function (Blueprint $table) {
            // Bannières supplémentaires du défilement : [{id, chemin, position}, ...].
            $table->json('bannieres')->nullable()->after('banniere_path');
            // Cadrage vertical (0 = haut, 100 = bas) de la bannière principale.
            $table->unsignedTinyInteger('banniere_position')->default(50)->after('bannieres');
        });
    }

    public function down(): void
    {
        Schema::table('paroisses', function (Blueprint $table) {
            $table->dropColumn(['bannieres', 'banniere_position']);
        });
    }
};
