<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('titre', 150);
            $table->text('description')->nullable();
            $table->date('date');
            $table->string('heure', 5);
            $table->unsignedSmallInteger('duree_minutes')->nullable();
            $table->string('couleur', 7)->default('#7c3aed');
            $table->string('recurrence', 20)->default('aucune');
            $table->unsignedSmallInteger('rappel_minutes')->default(15);
            $table->string('statut', 20)->default('a_faire');
            $table->json('occurrences_faites')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('taches');
    }
};
