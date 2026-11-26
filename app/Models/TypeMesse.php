<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParoisse;
use Database\Factories\TypeMesseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TypeMesse extends Model
{
    /** @use HasFactory<TypeMesseFactory> */
    use BelongsToParoisse, HasFactory;

    protected $table = 'types_messe';

    protected $fillable = [
        'paroisse_id',
        'nom',
        'description',
        'offrande',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'offrande' => 'decimal:2',
            'actif' => 'boolean',
        ];
    }

    /** @return array<string, string> */
    public static function optionsPourParoisse(int $paroisseId): array
    {
        return static::forParoisse($paroisseId)
            ->where('actif', true)
            ->orderBy('nom')
            ->get(['id', 'nom'])
            ->mapWithKeys(fn (TypeMesse $type): array => [(string) $type->id => $type->nom])
            ->all();
    }

    public function scopeActifs(Builder $query): Builder
    {
        return $query->where('actif', true);
    }
}
