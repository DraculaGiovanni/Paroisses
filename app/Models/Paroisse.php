<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Paroisse extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom', 'slug', 'diocese', 'ville', 'adresse', 'latitude', 'longitude', 'telephone',
        'email', 'whatsapp_channel_url', 'logo_path', 'banniere_path', 'bannieres', 'banniere_position', 'bannieres_defilement', 'bannieres_intervalle', 'couleur_principale',
    ];

    protected function casts(): array
    {
        return [
            'bannieres' => 'array',
            'banniere_position' => 'integer',
            'bannieres_defilement' => 'boolean',
            'bannieres_intervalle' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    /** Paroisses réelles : la paroisse de démonstration du support n'apparaît jamais dans les listes publiques. */
    public function scopePubliques(Builder $query): Builder
    {
        return $query->where($query->getModel()->qualifyColumn('est_test'), false);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function horaires(): HasMany
    {
        return $this->hasMany(Horaire::class);
    }

    public function annonces(): HasMany
    {
        return $this->hasMany(Annonce::class);
    }

    /**
     * Scope pour charger uniquement les données publiques d'une paroisse.
     */
    public function scopeForPublic($query, string $slug)
    {
        return $query->where('slug', $slug)
            ->select(['id', 'nom', 'diocese', 'adresse', 'telephone', 'email', 'whatsapp_channel_url']);
    }

    public static function uniqueSlug(string $nom): string
    {
        $base = Str::slug($nom);   // "Notre Dame des Apôtres" devient "notre-dame-des-apotres"
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
