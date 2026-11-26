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
        ];
    }
}
