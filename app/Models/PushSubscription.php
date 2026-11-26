<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParoisse;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Abonnement Web Push d'un appareil à une paroisse.
 *
 * Aucune donnée personnelle n'est stockée : pas de nom, de téléphone ni d'adresse IP.
 * L'identifiant d'appareil est un UUID opaque généré côté navigateur.
 */
class PushSubscription extends Model
{
    use BelongsToParoisse, HasFactory;

    protected $fillable = [
        'paroisse_id',
        'user_id',
        'device_id',
        'endpoint',
        'p256dh_key',
        'auth_token',
    ];
}
