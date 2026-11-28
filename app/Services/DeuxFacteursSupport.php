<?php

namespace App\Services;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Règles de la 2FA du support : verrouillage, codes de secours, validation de session.
 */
class DeuxFacteursSupport
{
    public const ECHECS_MAX = 5;

    public const VERROUILLAGE_MINUTES = 15;

    public const INACTIVITE_MINUTES = 30;

    public const CODES_SECOURS = 8;

    public function __construct(private readonly AuditSupport $audit) {}

    public function estVerrouille(User $utilisateur): bool
    {
        return $utilisateur->verrouille_jusqua !== null && $utilisateur->verrouille_jusqua->isFuture();
    }

    /**
     * Contrôle un code TOTP ou un code de secours. Compte les échecs et verrouille après ECHECS_MAX.
     * Renvoie true si le code est bon (session à valider par l'appelant).
     */
    public function controler(User $utilisateur, string $code, bool $codeSecours = false): bool
    {
        if ($this->estVerrouille($utilisateur)) {
            return false;
        }

        $accepte = $codeSecours ? $this->consommerCodeSecours($utilisateur, $code) : $this->verifierTotp($utilisateur, $code);

        if ($accepte) {
            $utilisateur->forceFill(['echecs_2fa' => 0, 'verrouille_jusqua' => null])->save();

            return true;
        }

        $echecs = $utilisateur->echecs_2fa + 1;
        $this->audit->enregistrer('2fa.echec', $utilisateur, apres: ['echecs' => $echecs], acteur: $utilisateur);

        if ($echecs >= self::ECHECS_MAX) {
            $utilisateur->forceFill(['echecs_2fa' => 0, 'verrouille_jusqua' => now()->addMinutes(self::VERROUILLAGE_MINUTES)])->save();
            $this->audit->enregistrer('2fa.verrouille', $utilisateur, apres: ['jusqua' => $utilisateur->verrouille_jusqua->toDateTimeString()], acteur: $utilisateur);
        } else {
            $utilisateur->forceFill(['echecs_2fa' => $echecs])->save();
        }

        return false;
    }

    /**
     * @return list<string> Codes en clair, à montrer UNE fois ; seuls leurs hachés sont stockés.
     */
    public function genererCodesSecours(User $utilisateur): array
    {
        $codes = [];
        for ($i = 0; $i < self::CODES_SECOURS; $i++) {
            $codes[] = Str::lower(Str::random(5).'-'.Str::random(5));
        }

        $utilisateur->forceFill(['codes_secours' => array_map(fn (string $code): string => Hash::make($code), $codes)])->save();

        return $codes;
    }

    public function validerSession(): void
    {
        session(['2fa_valide_le' => now()->timestamp, 'support_derniere_activite' => now()->timestamp]);
    }

    public function sessionRecente(int $minutes): bool
    {
        $valide = session('2fa_valide_le');

        return is_int($valide) && (now()->timestamp - $valide) < $minutes * 60;
    }

    private function verifierTotp(User $utilisateur, string $code): bool
    {
        if ($utilisateur->totp_secret === null) {
            return false;
        }

        $pas = Totp::verifier($utilisateur->totp_secret, $code, $utilisateur->totp_dernier_pas);

        if ($pas === null) {
            return false;
        }

        $utilisateur->forceFill(['totp_dernier_pas' => $pas])->save();

        return true;
    }

    private function consommerCodeSecours(User $utilisateur, string $code): bool
    {
        $code = Str::lower(trim($code));
        $restants = $utilisateur->codes_secours ?? [];

        foreach ($restants as $index => $hache) {
            if (Hash::check($code, $hache)) {
                unset($restants[$index]);
                $utilisateur->forceFill(['codes_secours' => array_values($restants)])->save();
                $this->audit->enregistrer('2fa.code_secours', $utilisateur, apres: ['restants' => count($restants)], acteur: $utilisateur);

                return true;
            }
        }

        return false;
    }
}
