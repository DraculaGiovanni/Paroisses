<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creneaux', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('paroisse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('date')->nullable();
            $table->unsignedTinyInteger('jour_semaine')->nullable();
            $table->string('heure_debut', 5);
            $table->string('heure_fin', 5)->nullable();
            $table->string('lieu', 255)->nullable();
            $table->string('note', 255)->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->index(['paroisse_id', 'date', 'heure_debut']);
            $table->index(['paroisse_id', 'jour_semaine']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('creneaux');
    }
};
