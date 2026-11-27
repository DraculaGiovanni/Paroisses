<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('causes_don', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paroisse_id')->constrained()->cascadeOnDelete();
            $table->string('titre', 120);
            $table->text('description')->nullable();
            $table->unsignedInteger('objectif')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->index(['paroisse_id', 'actif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('causes_don');
    }
};
