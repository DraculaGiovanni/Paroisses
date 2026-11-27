<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PublicParoisseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * Expose uniquement les données publiques de la paroisse.
     * Pas d'emails internes, pas d'IDs non nécessaires.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'nom' => $this->nom,
            'diocese' => $this->diocese,
            'ville' => $this->ville,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'adresse' => $this->adresse,
            'telephone' => $this->telephone,
            'email' => $this->email,
            'whatsapp_channel_url' => $this->whatsapp_channel_url,
            'couleur_principale' => $this->couleur_principale,
            'logo_url' => $this->logo_path ? Storage::url($this->logo_path) : null,
            'banniere_url' => $this->banniere_path ? Storage::url($this->banniere_path) : null,
            'bannieres' => $this->bannieresPubliques(),
            'bannieres_defilement' => (bool) ($this->bannieres_defilement ?? true),
            'bannieres_intervalle' => (int) ($this->bannieres_intervalle ?? 6),
        ];
    }

    /**
     * Images du défilement : la bannière principale d'abord, puis les supplémentaires,
     * chacune avec son cadrage vertical (0 = haut, 100 = bas).
     *
     * @return list<array{url: string, position: int}>
     */
    private function bannieresPubliques(): array
    {
        $images = [];

        if ($this->banniere_path) {
            $images[] = ['url' => Storage::url($this->banniere_path), 'position' => (int) ($this->banniere_position ?? 50)];
        }

        foreach ($this->bannieres ?? [] as $banniere) {
            $images[] = ['url' => Storage::url($banniere['chemin']), 'position' => (int) ($banniere['position'] ?? 50)];
        }

        return $images;
    }
}
