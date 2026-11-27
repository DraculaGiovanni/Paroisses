<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('moyens_paiement', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paroisse_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('titulaire', 100);
            $table->string('numero', 60);
            $table->string('note', 150)->nullable();
            $table->boolean('actif')->default(true);
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();

            $table->index(['paroisse_id', 'actif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moyens_paiement');
    }
};
