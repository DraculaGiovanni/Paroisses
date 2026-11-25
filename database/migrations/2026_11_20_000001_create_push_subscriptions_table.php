<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paroisse_id')->constrained()->cascadeOnDelete();
            $table->string('device_id', 64);
            $table->string('endpoint', 512);
            $table->string('p256dh_key', 255);
            $table->string('auth_token', 255);
            $table->timestamps();

            $table->unique(['paroisse_id', 'device_id']);
            $table->unique('endpoint');
            $table->index(['paroisse_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');
    }
};
