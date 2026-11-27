<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Un fidèle sans paroisse suivie peut recevoir des rappels personnels. */
    public function up(): void
    {
        Schema::table('notifications_fidele', function (Blueprint $table): void {
            $table->foreignId('paroisse_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        //
    }
};
