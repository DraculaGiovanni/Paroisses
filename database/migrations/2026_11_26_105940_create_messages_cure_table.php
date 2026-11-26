<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages_cure', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('paroisse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('destinataire_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('anonyme')->default(false);
            $table->text('message');
            $table->string('statut', 15)->default('nouveau');
            $table->timestamp('date_lecture')->nullable();
            $table->timestamps();

            $table->index(['paroisse_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages_cure');
    }
};
