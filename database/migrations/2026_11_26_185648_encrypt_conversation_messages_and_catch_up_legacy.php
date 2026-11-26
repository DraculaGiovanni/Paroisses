<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * 1. Chiffre en base le texte des messages et le nom des fichiers (clé APP_KEY),
     *    ainsi que le contenu des pièces jointes déjà stockées.
     * 2. Rattrape les anciens messages nominatifs (table messages_cure) et leurs
     *    réponses qui ne figureraient pas encore dans les conversations.
     */
    public function up(): void
    {
        Schema::table('conversation_messages', function (Blueprint $table): void {
            $table->boolean('fichier_chiffre')->default(false)->after('fichier_taille');
            // Le nom chiffré est plus long que le nom d'origine.
            $table->text('fichier_nom')->nullable()->change();
        });

        $this->chiffrerLignesExistantes();
        $this->rattraperAnciensMessages();
    }

    public function down(): void
    {
        Schema::table('conversation_messages', function (Blueprint $table): void {
            $table->dropColumn('fichier_chiffre');
        });
    }

    private function estChiffre(?string $valeur): bool
    {
        if ($valeur === null || $valeur === '') {
            return true;
        }

        try {
            Crypt::decryptString($valeur);

            return true;
        } catch (DecryptException) {
            return false;
        }
    }

    private function chiffrerLignesExistantes(): void
    {
        DB::table('conversation_messages')->orderBy('id')->each(function (object $ligne): void {
            $maj = [];

            if (! $this->estChiffre($ligne->corps)) {
                $maj['corps'] = Crypt::encryptString($ligne->corps);
            }
            if (! $this->estChiffre($ligne->fichier_nom)) {
                $maj['fichier_nom'] = Crypt::encryptString($ligne->fichier_nom);
            }

            if ($ligne->fichier_chemin !== null && ! $ligne->fichier_chiffre) {
                $disque = Storage::disk('local');

                if ($disque->exists($ligne->fichier_chemin)) {
                    $disque->put($ligne->fichier_chemin, Crypt::encryptString($disque->get($ligne->fichier_chemin)));
                    $maj['fichier_chiffre'] = true;
                }
            }

            if ($maj !== []) {
                DB::table('conversation_messages')->where('id', $ligne->id)->update($maj);
            }
        });
    }

    private function rattraperAnciensMessages(): void
    {
        if (! Schema::hasTable('messages_cure')) {
            return;
        }

        DB::table('messages_cure')
            ->whereNotNull('user_id')
            ->where('anonyme', false)
            ->orderBy('id')
            ->each(function (object $ancien): void {
                $existe = fn (string $sens, $date): bool => DB::table('conversation_messages')
                    ->where('paroisse_id', $ancien->paroisse_id)
                    ->where('fidele_id', $ancien->user_id)
                    ->where('sens', $sens)
                    ->where('created_at', $date)
                    ->exists();

                if (! $existe('fidele', $ancien->created_at)) {
                    DB::table('conversation_messages')->insert([
                        'paroisse_id' => $ancien->paroisse_id,
                        'fidele_id' => $ancien->user_id,
                        'auteur_id' => $ancien->user_id,
                        'sens' => 'fidele',
                        'type' => 'texte',
                        'corps' => Crypt::encryptString((string) $ancien->message),
                        'lu_le' => $ancien->date_lecture ?? $ancien->repondu_le,
                        'created_at' => $ancien->created_at,
                        'updated_at' => $ancien->created_at,
                    ]);
                }

                $dateReponse = $ancien->repondu_le ?? $ancien->created_at;

                if (! empty($ancien->reponse) && ! $existe('cure', $dateReponse)) {
                    DB::table('conversation_messages')->insert([
                        'paroisse_id' => $ancien->paroisse_id,
                        'fidele_id' => $ancien->user_id,
                        'auteur_id' => $ancien->destinataire_id,
                        'sens' => 'cure',
                        'type' => 'texte',
                        'corps' => Crypt::encryptString((string) $ancien->reponse),
                        'lu_le' => null,
                        'created_at' => $dateReponse,
                        'updated_at' => $dateReponse,
                    ]);
                }
            });
    }
};
