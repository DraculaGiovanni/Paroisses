<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('versions_code', function (Blueprint $table) {
            $table->id();
            $table->string('chemin', 400);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('origine', 20)->default('edition');
            $table->string('message', 255);
            $table->char('hash', 64);
            $table->unsignedInteger('taille');
            $table->longText('contenu');
            $table->string('github_statut', 20)->default('sans');
            $table->string('github_commit', 40)->nullable();
            $table->string('github_message', 255)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['chemin', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('versions_code');
    }
};
