<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Chiffre à l'écriture ; à la lecture, déchiffre, et renvoie la valeur telle quelle
 * si elle n'est pas (encore) chiffrée. Évite une erreur 500 sur une ligne ancienne,
 * le temps que la migration de chiffrement soit passée.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
class ChiffreTolerant implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return $value;
        }
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null || $value === '' ? $value : Crypt::encryptString((string) $value);
    }
}
