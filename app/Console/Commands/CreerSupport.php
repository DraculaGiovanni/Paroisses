<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Prépare la création d'un compte support SANS l'insérer : l'hébergement n'a pas de terminal,
 * le propriétaire exécute la requête affichée dans phpMyAdmin. Aucune route web ne crée un support.
 */
class CreerSupport extends Command
{
    protected $signature = 'support:creer {email : Adresse e-mail du compte} {nom : Nom affiché}';

    protected $description = 'Affiche la requête SQL qui crée un compte support (à exécuter dans phpMyAdmin)';

    public function handle(): int
    {
        $email = (string) $this->argument('email');

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Adresse e-mail invalide.');

            return self::FAILURE;
        }

        $motDePasse = (string) $this->secret('Mot de passe provisoire (12 caractères minimum)');

        if (mb_strlen($motDePasse) < 12) {
            $this->error('Le mot de passe doit contenir au moins 12 caractères.');

            return self::FAILURE;
        }

        $quote = fn (string $valeur): string => "'".str_replace(['\\', "'"], ['\\\\', "''"], $valeur)."'";

        $this->newLine();
        $this->info('À exécuter dans phpMyAdmin (onglet SQL) sur la base du site :');
        $this->newLine();
        $this->line(sprintf(
            "INSERT INTO `users` (`name`, `email`, `email_verified_at`, `password`, `role`, `paroisse_id`, `actif`, `must_change_password`, `permissions`, `created_at`, `updated_at`) VALUES (%s, %s, NOW(), %s, 'support', NULL, 1, 1, '[]', NOW(), NOW());",
            $quote((string) $this->argument('nom')),
            $quote($email),
            $quote(Hash::make($motDePasse)),
        ));
        $this->newLine();
        $this->comment('Le mot de passe sera à changer à la première connexion, puis la 2FA sera obligatoire.');

        return self::SUCCESS;
    }
}
