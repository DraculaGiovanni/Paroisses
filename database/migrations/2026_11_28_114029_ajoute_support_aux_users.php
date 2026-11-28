<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // 2FA du rôle support (TOTP). Le secret est chiffré par le cast du modèle.
            $table->text('totp_secret')->nullable();
            $table->timestamp('totp_confirme_le')->nullable();
            $table->unsignedBigInteger('totp_dernier_pas')->nullable();
            $table->json('codes_secours')->nullable();
            $table->unsignedTinyInteger('echecs_2fa')->default(0);
            $table->timestamp('verrouille_jusqua')->nullable();
            // Compte de test : au plus UN par membre du support (NULL autorisé plusieurs fois).
            $table->foreignId('compte_test_de')->nullable()->unique()->constrained('users')->nullOnDelete();
        });

        Schema::table('paroisses', function (Blueprint $table) {
            $table->boolean('est_test')->default(false)->index();
        });

        Schema::table('dons', function (Blueprint $table) {
            // Le fidèle retrouve SES dons ; le nom montré à la paroisse reste « Anonyme » si demandé.
            $table->foreignId('user_id')->nullable()->after('paroisse_id')->constrained()->nullOnDelete();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('dons', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('paroisses', function (Blueprint $table) {
            $table->dropIndex(['est_test']);
            $table->dropColumn('est_test');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('compte_test_de');
            $table->dropColumn(['totp_secret', 'totp_confirme_le', 'totp_dernier_pas', 'codes_secours', 'echecs_2fa', 'verrouille_jusqua']);
        });
    }
};
