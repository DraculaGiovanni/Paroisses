<?php

namespace App\Http\Requests\Admin\RendezVous;

use App\Models\RendezVous;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class DeplacerRendezVousRequest extends FormRequest
{
    public function authorize(): bool
    {
        $rendezVous = $this->route('rendez_vous');

        return $rendezVous instanceof RendezVous && Gate::allows('update', $rendezVous);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'nouveau_creneau' => ['sometimes', 'boolean'],
            'creneau_id' => [
                'nullable',
                'integer',
                'exists:creneaux,id',
                'required_without:nouveau_creneau',
            ],
            'date_rdv' => ['required', 'date', 'after_or_equal:today'],
            'heure_fin' => ['nullable', 'date_format:H:i', 'after:heure_debut'],
        ];

        // Une heure de début est obligatoire uniquement quand on crée le créneau.
        $rules['heure_debut'] = $this->boolean('nouveau_creneau')
            ? ['required', 'date_format:H:i']
            : ['nullable', 'date_format:H:i'];

        return $rules;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'creneau_id' => 'créneau',
            'date_rdv' => 'date',
            'heure_debut' => 'heure de début',
            'heure_fin' => 'heure de fin',
        ];
    }
}
