<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages_cure', function (Blueprint $table) {
            $table->text('reponse')->nullable()->after('message');
            $table->timestamp('repondu_le')->nullable()->after('reponse');
        });

        Schema::table('push_subscriptions', function (Blueprint $table) {
            // Renseigné seulement si le fidèle est connecté au moment de l'abonnement :
            // permet d'envoyer une notification personnelle (réponse du curé, rendez-vous).
            $table->foreignId('user_id')->nullable()->after('paroisse_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('push_subscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('messages_cure', function (Blueprint $table) {
            $table->dropColumn(['reponse', 'repondu_le']);
        });
    }
};
