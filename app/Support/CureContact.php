<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

class CureContact
{
    /**
     * Lien WhatsApp public du curé d'une paroisse, s'il est renseigné.
     * Les créneaux étant attribués aux admins, on privilégie un admin lié à un créneau.
     */
    /**
     * Version mise en cache pour la page publique chaude (aucune requête SQL).
     *
     * @return array{url: string|null}
     */
    public static function cachedWhatsappUrl(int $paroisseId): array
    {
        return Cache::remember("paroisse:{$paroisseId}:cure-whatsapp", 600, static fn (): array => [
            'url' => self::whatsappUrl($paroisseId),
        ]);
    }

    public static function whatsappUrl(int $paroisseId): ?string
    {
        $users = User::query()
            ->where('paroisse_id', $paroisseId)
            ->where('role', 'admin')
            ->where('actif', true)
            ->get(['id', 'whatsapp_cure_url']);

        $avecLien = $users->first(fn (User $user): bool => filled($user->whatsapp_cure_url));

        return $avecLien?->whatsapp_cure_url;
    }
}
