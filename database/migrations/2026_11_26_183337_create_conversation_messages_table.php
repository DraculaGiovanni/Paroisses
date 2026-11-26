<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Messagerie façon WhatsApp : une conversation par fidèle et par paroisse,
     * faite de messages texte, vocaux, images, vidéos et documents, avec réponse
     * à un message précis (citation) et accusé de lecture.
     */
    public function up(): void
    {
        Schema::create('conversation_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('paroisse_id')->constrained('paroisses')->cascadeOnDelete();
            $table->foreignId('fidele_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('auteur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sens', 10); // fidele | cure
            $table->string('type', 12)->default('texte'); // texte | audio | image | video | document
            $table->text('corps')->nullable();
            $table->foreignId('reponse_a_id')->nullable()->constrained('conversation_messages')->nullOnDelete();
            $table->string('fichier_chemin')->nullable();
            $table->string('fichier_nom')->nullable();
            $table->string('fichier_mime', 100)->nullable();
            $table->unsignedBigInteger('fichier_taille')->nullable();
            $table->unsignedSmallInteger('duree')->nullable(); // secondes, vocaux
            $table->timestamp('lu_le')->nullable();
            $table->timestamp('supprime_le')->nullable();
            $table->timestamps();

            $table->index(['paroisse_id', 'fidele_id', 'id']);
            $table->index(['paroisse_id', 'sens', 'lu_le']);
        });

        $this->reprendreAnciensMessages();
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_messages');
    }

    /**
     * Les messages nominatifs déjà échangés (et la réponse du curé, le cas échéant)
     * rejoignent la nouvelle conversation. Les messages anonymes restent à part.
     */
    private function reprendreAnciensMessages(): void
    {
        if (! Schema::hasTable('messages_cure')) {
            return;
        }

        DB::table('messages_cure')
            ->whereNotNull('user_id')
            ->where('anonyme', false)
            ->orderBy('id')
            ->each(function (object $ancien): void {
                $lu = $ancien->date_lecture ?? $ancien->repondu_le;

                DB::table('conversation_messages')->insert([
                    'paroisse_id' => $ancien->paroisse_id,
                    'fidele_id' => $ancien->user_id,
                    'auteur_id' => $ancien->user_id,
                    'sens' => 'fidele',
                    'type' => 'texte',
                    'corps' => $ancien->message,
                    'lu_le' => $lu,
                    'created_at' => $ancien->created_at,
                    'updated_at' => $ancien->created_at,
                ]);

                if (! empty($ancien->reponse)) {
                    DB::table('conversation_messages')->insert([
                        'paroisse_id' => $ancien->paroisse_id,
                        'fidele_id' => $ancien->user_id,
                        'auteur_id' => $ancien->destinataire_id,
                        'sens' => 'cure',
                        'type' => 'texte',
                        'corps' => $ancien->reponse,
                        'lu_le' => $ancien->repondu_le,
                        'created_at' => $ancien->repondu_le ?? $ancien->created_at,
                        'updated_at' => $ancien->repondu_le ?? $ancien->created_at,
                    ]);
                }
            });
    }
};
