<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Paroisse « suivie » par un fidèle : elle alimente son tableau de bord.
     * Distincte de paroisse_id, réservé à l'équipe (isolation par paroisse).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('paroisse_suivie_id')->nullable()->after('paroisse_id')
                ->constrained('paroisses')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('paroisse_suivie_id');
        });
    }
};
