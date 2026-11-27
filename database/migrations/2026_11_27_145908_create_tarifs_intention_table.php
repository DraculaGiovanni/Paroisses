<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarifs_intention', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paroisse_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->unsignedInteger('montant');
            $table->timestamps();

            $table->unique(['paroisse_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarifs_intention');
    }
};
