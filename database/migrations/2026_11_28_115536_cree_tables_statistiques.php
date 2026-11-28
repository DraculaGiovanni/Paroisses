<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Une ligne par connexion réussie. Ni IP, ni User-Agent complet.
        Schema::create('connexions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('role', 20);
            $table->unsignedBigInteger('paroisse_id')->nullable();
            $table->string('appareil', 10)->default('inconnu');
            $table->timestamp('connecte_le')->index();
            $table->index(['user_id', 'connecte_le']);
        });

        // Au plus UNE ligne par utilisateur et par heure : base du DAU, WAU, MAU et de la heatmap.
        Schema::create('activite_horaire', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('jour');
            $table->unsignedTinyInteger('heure');
            $table->string('role', 20);
            $table->unsignedBigInteger('paroisse_id')->nullable();
            $table->unique(['user_id', 'jour', 'heure']);
            $table->index(['jour', 'heure']);
            $table->index(['paroisse_id', 'jour']);
        });

        // Au plus UNE ligne par utilisateur, fonctionnalité et jour.
        Schema::create('usage_fonctionnalites', function (Blueprint $table) {
            $table->id();
            $table->date('jour');
            $table->string('fonctionnalite', 40);
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('paroisse_id')->nullable();
            $table->unique(['jour', 'fonctionnalite', 'user_id']);
            $table->index(['fonctionnalite', 'jour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usage_fonctionnalites');
        Schema::dropIfExists('activite_horaire');
        Schema::dropIfExists('connexions');
    }
};
