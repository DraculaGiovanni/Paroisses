<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_audit_support', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acteur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('acteur_nom', 100);
            $table->string('action', 50)->index();
            $table->string('cible_type', 60)->nullable();
            $table->string('cible_id', 120)->nullable();
            $table->json('avant')->nullable();
            $table->json('apres')->nullable();
            $table->string('motif', 255)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('navigateur', 160)->nullable();
            $table->boolean('via_test')->default(false);
            // sha256(empreinte précédente + ligne) : toute suppression ou modification se voit.
            $table->char('empreinte', 64);
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_audit_support');
    }
};
