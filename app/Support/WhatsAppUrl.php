<?php

namespace App\Support;

use App\Models\Paroisse;
use Illuminate\Support\Str;

class WhatsAppUrl
{
    /**
     * Préremplit un message sur un lien wa.me existant (sans API payante).
     */
    public static function avecMessage(?string $lien, string $message): ?string
    {
        if ($lien === null || trim($lien) === '') {
            return null;
        }

        if (! Str::startsWith($lien, ['https://wa.me/', 'https://chat.whatsapp.com/'])) {
            return null;
        }

        $separateur = str_contains($lien, '?') ? '&' : '?';

        return $lien.$separateur.'text='.rawurlencode($message);
    }

    /**
     * Préfère le lien du curé, puis celui de la paroisse.
     */
    public static function pourParoisse(Paroisse $paroisse, string $message): ?string
    {
        $lienCure = CureContact::whatsappUrl($paroisse->id);

        return self::avecMessage($lienCure ?? $paroisse->whatsapp_channel_url, $message);
    }
}
