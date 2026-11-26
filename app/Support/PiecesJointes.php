<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * Règles des pièces jointes de la messagerie : tout type de document est accepté,
 * sauf les fichiers exécutables ou actifs. Le type affiché et servi est toujours
 * déterminé côté serveur, jamais d'après ce que déclare le navigateur.
 */
final class PiecesJointes
{
    /** Extensions refusées : exécutables, scripts, pages actives. */
    public const EXTENSIONS_REFUSEES = [
        'php', 'php3', 'php4', 'php5', 'php7', 'phtml', 'phar', 'pht', 'exe', 'dll', 'msi', 'bat', 'cmd', 'com',
        'scr', 'vbs', 'vbe', 'ps1', 'sh', 'bash', 'js', 'mjs', 'jar', 'html', 'htm', 'xhtml', 'svg', 'xml',
        'htaccess', 'htpasswd', 'apk', 'app', 'deb', 'rpm', 'lnk', 'reg', 'wsf',
    ];

    /** Types servis dans la page (aperçu) ; tout le reste est téléchargé. */
    private const MIME_PAR_EXTENSION = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif',
        'webp' => 'image/webp', 'heic' => 'image/heic', 'heif' => 'image/heif', 'avif' => 'image/avif',
        'mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'aac' => 'audio/aac', 'wav' => 'audio/wav',
        'ogg' => 'audio/ogg', 'oga' => 'audio/ogg', 'opus' => 'audio/ogg', 'weba' => 'audio/webm',
        'mp4' => 'video/mp4', 'mov' => 'video/quicktime', 'webm' => 'video/webm', 'm4v' => 'video/mp4', '3gp' => 'video/3gpp',
        'pdf' => 'application/pdf',
    ];

    /** Types affichables directement dans le navigateur. */
    private const APERCU = ['image/', 'audio/', 'video/', 'application/pdf'];

    public static function extension(string $nomOriginal): string
    {
        $extension = strtolower(pathinfo($nomOriginal, PATHINFO_EXTENSION));

        return preg_replace('/[^a-z0-9]/', '', $extension) ?: 'bin';
    }

    public static function estRefusee(string $nomOriginal): bool
    {
        $nom = strtolower($nomOriginal);

        foreach (explode('.', $nom) as $segment) {
            if (in_array(preg_replace('/[^a-z0-9]/', '', $segment), self::EXTENSIONS_REFUSEES, true)) {
                return true;
            }
        }

        return false;
    }

    /** Nom d'affichage nettoyé (aucun chemin, longueur bornée). */
    public static function nomAffichable(string $nomOriginal): string
    {
        $nom = trim(preg_replace('/[\x00-\x1F\x7F\/\\\\]+/', '', basename($nomOriginal)) ?? '');

        return mb_substr($nom !== '' ? $nom : 'fichier', 0, 150);
    }

    public static function mime(UploadedFile $fichier, bool $vocal): string
    {
        $extension = self::extension($fichier->getClientOriginalName());

        if ($vocal) {
            return match ($extension) {
                'mp4', 'm4a' => 'audio/mp4',
                'ogg', 'oga', 'opus' => 'audio/ogg',
                default => 'audio/webm',
            };
        }

        return self::MIME_PAR_EXTENSION[$extension]
            ?? ($fichier->getMimeType() ?: 'application/octet-stream');
    }

    /** texte non concerné : audio | image | video | document. */
    public static function type(string $mime, bool $vocal): string
    {
        return match (true) {
            $vocal, str_starts_with($mime, 'audio/') => 'audio',
            str_starts_with($mime, 'image/') => 'image',
            str_starts_with($mime, 'video/') => 'video',
            default => 'document',
        };
    }

    public static function peutEtreAffiche(?string $mime): bool
    {
        if ($mime === null) {
            return false;
        }

        foreach (self::APERCU as $prefixe) {
            if (str_starts_with($mime, $prefixe)) {
                return true;
            }
        }

        return false;
    }
}
