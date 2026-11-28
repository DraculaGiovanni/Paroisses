<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Prépare la réinitialisation de la 2FA d'un support SANS l'appliquer : seul le propriétaire du site,
 * avec accès à la base, peut la faire (jamais depuis l'interface, où un compte volé pourrait l'utiliser).
 */
class ReinitialiserDeuxFacteursSupport extends Command
{
    protected $signature = 'support:reset-2fa {email : Adresse e-mail du compte support}';

    protected $description = 'Affiche la requête SQL qui réinitialise la 2FA d\'un support (à exécuter dans phpMyAdmin)';

    public function handle(): int
    {
        $email = (string) $this->argument('email');

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Adresse e-mail invalide.');

            return self::FAILURE;
        }

        $valeur = "'".str_replace(['\\', "'"], ['\\\\', "''"], $email)."'";

        $this->newLine();
        $this->info('À exécuter dans phpMyAdmin (onglet SQL) sur la base du site :');
        $this->newLine();
        $this->line("UPDATE `users` SET `totp_secret` = NULL, `totp_confirme_le` = NULL, `totp_dernier_pas` = NULL, `codes_secours` = NULL, `echecs_2fa` = 0, `verrouille_jusqua` = NULL WHERE `email` = {$valeur} AND `role` = 'support';");
        $this->newLine();
        $this->comment('À la prochaine connexion, la personne devra réactiver la 2FA et recevra de nouveaux codes de secours.');

        return self::SUCCESS;
    }
}
