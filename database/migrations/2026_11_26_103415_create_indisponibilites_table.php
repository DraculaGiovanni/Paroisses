<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indisponibilites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('paroisse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('date');
            $table->string('heure_debut', 5)->nullable();
            $table->string('heure_fin', 5)->nullable();
            $table->string('motif', 255)->nullable();
            $table->timestamps();

            $table->index(['paroisse_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indisponibilites');
    }
};
