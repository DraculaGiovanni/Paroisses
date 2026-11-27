<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paroisse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fidele_id')->constrained('users')->cascadeOnDelete();
            $table->string('statut', 20)->default('en_attente');
            $table->timestamp('decide_le')->nullable();
            $table->foreignId('decide_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['paroisse_id', 'fidele_id']);
        });

        // Les conversations déjà ouvertes avant cette règle restent utilisables : elles sont acceptées.
        $maintenant = now();
        DB::table('conversation_messages')
            ->select('paroisse_id', 'fidele_id')
            ->distinct()
            ->orderBy('paroisse_id')
            ->orderBy('fidele_id')
            ->get()
            ->chunk(200)
            ->each(function ($lignes) use ($maintenant): void {
                DB::table('conversations')->insert($lignes->map(fn ($ligne): array => [
                    'paroisse_id' => $ligne->paroisse_id,
                    'fidele_id' => $ligne->fidele_id,
                    'statut' => 'acceptee',
                    'decide_le' => $maintenant,
                    'created_at' => $maintenant,
                    'updated_at' => $maintenant,
                ])->all());
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
