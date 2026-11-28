<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets_support', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 12)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paroisse_id')->nullable()->constrained()->nullOnDelete();
            $table->string('role_demandeur', 20);
            $table->string('categorie', 20);
            $table->string('priorite', 20)->default('normale');
            $table->string('sujet', 150);
            $table->text('description');
            $table->string('statut', 20)->default('ouvert');
            $table->json('contexte')->nullable();
            $table->foreignId('assigne_a')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('reponse_non_lue')->default(false);
            $table->timestamp('derniere_activite_le')->nullable();
            $table->timestamp('resolu_le')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'statut']);
            $table->index(['statut', 'derniere_activite_le']);
        });

        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets_support')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('auteur', 12);
            $table->boolean('interne')->default(false);
            $table->text('message');
            $table->timestamps();

            $table->index(['ticket_id', 'created_at']);
        });

        Schema::create('ticket_pieces_jointes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets_support')->cascadeOnDelete();
            $table->foreignId('ticket_message_id')->nullable()->constrained('ticket_messages')->cascadeOnDelete();
            $table->string('chemin');
            $table->string('nom', 120);
            $table->unsignedInteger('taille');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_pieces_jointes');
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('tickets_support');
    }
};
