<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tache_id')->nullable()->constrained('taches')->cascadeOnDelete();
            $table->foreignId('rendez_vous_id')->nullable()->constrained('rendez_vous')->cascadeOnDelete();
            $table->string('type', 10);
            $table->dateTime('declenche_le');
            $table->dateTime('evenement_le');
            $table->string('cle', 120)->unique();
            $table->dateTime('envoye_le')->nullable();
            $table->dateTime('acquitte_le')->nullable();
            $table->timestamps();

            $table->index(['envoye_le', 'declenche_le']);
            $table->index(['user_id', 'acquitte_le', 'declenche_le']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};
