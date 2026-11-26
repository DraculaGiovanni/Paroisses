<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('liturgical_days', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('season', 20);
            $table->string('season_label', 40);
            $table->unsignedTinyInteger('season_week')->nullable();
            $table->string('color', 10);
            $table->string('rank', 25);
            $table->json('celebrations');
            $table->json('cycles')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('liturgical_days');
    }
};
