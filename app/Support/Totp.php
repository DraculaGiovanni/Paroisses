<?php

namespace App\Support;

/**
 * Mots de passe à usage unique basés sur le temps (RFC 6238), SHA-1, 6 chiffres, pas de 30 secondes.
 * Compatible Google Authenticator, Microsoft Authenticator, Aegis, etc. Aucune dépendance externe.
 */
final class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public const PAS = 30;

    public const CHIFFRES = 6;

    public static function genererSecret(int $octets = 20): string
    {
        return self::encoderBase32(random_bytes($octets));
    }

    public static function uri(string $secret, string $email, string $emetteur): string
    {
        return 'otpauth://totp/'.rawurlencode($emetteur.':'.$email)
            .'?secret='.$secret.'&issuer='.rawurlencode($emetteur).'&algorithm=SHA1&digits='.self::CHIFFRES.'&period='.self::PAS;
    }

    public static function pasPour(int $horodatage): int
    {
        return intdiv($horodatage, self::PAS);
    }

    public static function code(string $secret, int $pas): string
    {
        $cle = self::decoderBase32($secret);
        $hash = hash_hmac('sha1', pack('J', $pas), $cle, true);
        $decalage = ord($hash[19]) & 0x0F;
        $entier = unpack('N', substr($hash, $decalage, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($entier % (10 ** self::CHIFFRES)), self::CHIFFRES, '0', STR_PAD_LEFT);
    }

    /**
     * Vérifie un code avec une tolérance de plus ou moins $fenetre pas (dérive d'horloge).
     * Renvoie le pas accepté, ou null. Un pas déjà utilisé ($dernierPas) est refusé : pas de rejeu.
     */
    public static function verifier(string $secret, string $code, ?int $dernierPas = null, ?int $horodatage = null, int $fenetre = 1): ?int
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';

        if (preg_match('/^\d{'.self::CHIFFRES.'}$/', $code) !== 1) {
            return null;
        }

        $courant = self::pasPour($horodatage ?? time());
        $accepte = null;

        for ($pas = $courant - $fenetre; $pas <= $courant + $fenetre; $pas++) {
            // Pas de sortie anticipée : le temps de calcul ne dépend pas de la position du bon code.
            if (hash_equals(self::code($secret, $pas), $code) && ($dernierPas === null || $pas > $dernierPas)) {
                $accepte = $pas;
            }
        }

        return $accepte;
    }

    public static function encoderBase32(string $binaire): string
    {
        $bits = '';
        foreach (str_split($binaire) as $octet) {
            $bits .= str_pad(decbin(ord($octet)), 8, '0', STR_PAD_LEFT);
        }

        $resultat = '';
        foreach (str_split($bits, 5) as $groupe) {
            $resultat .= self::ALPHABET[bindec(str_pad($groupe, 5, '0', STR_PAD_RIGHT))];
        }

        return $resultat;
    }

    public static function decoderBase32(string $texte): string
    {
        $bits = '';
        foreach (str_split(strtoupper(rtrim($texte, '='))) as $caractere) {
            $position = strpos(self::ALPHABET, $caractere);

            if ($position === false) {
                continue;
            }

            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }

        $binaire = '';
        foreach (str_split($bits, 8) as $groupe) {
            if (strlen($groupe) === 8) {
                $binaire .= chr(bindec($groupe));
            }
        }

        return $binaire;
    }
}
