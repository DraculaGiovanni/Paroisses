<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aelf_readings', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('zone', 30);
            $table->json('payload');
            $table->timestamp('fetched_at');
            $table->timestamps();

            $table->unique(['date', 'zone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aelf_readings');
    }
};
