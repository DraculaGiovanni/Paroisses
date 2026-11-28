<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Journal d'audit du support : en ajout seulement. Toute modification ou suppression par
 * l'application est refusée ; l'altération directe en base est détectée par la chaîne d'empreintes.
 */
class JournalAuditSupport extends Model
{
    public $timestamps = false;

    protected $table = 'journal_audit_support';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'avant' => 'array',
            'apres' => 'array',
            'via_test' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Le journal d’audit est en ajout seulement.'));
        static::deleting(fn () => throw new LogicException('Le journal d’audit est en ajout seulement.'));
    }
}
