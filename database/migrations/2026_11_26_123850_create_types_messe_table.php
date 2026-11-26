<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('types_messe', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('paroisse_id')->constrained()->cascadeOnDelete();
            $table->string('nom', 100);
            $table->string('description', 500)->nullable();
            $table->decimal('offrande', 10, 2)->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->unique(['paroisse_id', 'nom']);
            $table->index(['paroisse_id', 'actif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('types_messe');
    }
};
