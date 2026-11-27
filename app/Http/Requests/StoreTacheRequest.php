<?php

namespace App\Http\Requests;

use App\Models\Tache;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationRule;

class StoreTacheRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'titre' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'date' => ['required', 'date_format:Y-m-d'],
            'heure' => ['required', 'date_format:H:i'],
            'duree_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'couleur' => ['required', Rule::in(Tache::COULEURS)],
            'recurrence' => ['required', Rule::in(array_keys(Tache::RECURRENCES))],
            'rappel_minutes' => ['required', 'integer', Rule::in(Tache::RAPPELS_MINUTES)],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'duree_minutes' => 'durée',
            'rappel_minutes' => 'rappel',
        ];
    }
}
