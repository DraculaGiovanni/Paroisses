<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paroisses', function (Blueprint $table): void {
            $table->string('ville', 100)->nullable()->after('diocese');
            $table->decimal('latitude', 10, 8)->nullable()->after('adresse');
            $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
        });
    }

    public function down(): void
    {
        Schema::table('paroisses', function (Blueprint $table): void {
            $table->dropColumn(['ville', 'latitude', 'longitude']);
        });
    }
};
