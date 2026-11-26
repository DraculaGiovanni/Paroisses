<?php

namespace App\Http\Requests\Admin\Creneau;

use Illuminate\Foundation\Http\FormRequest;

class StoreIndisponibiliteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date', 'after_or_equal:today'],
            'heure_debut' => ['nullable', 'date_format:H:i', 'required_with:heure_fin'],
            'heure_fin' => ['nullable', 'date_format:H:i', 'after:heure_debut'],
            'motif' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'date' => 'date',
            'heure_debut' => 'heure de début',
            'heure_fin' => 'heure de fin',
            'motif' => 'motif',
        ];
    }
}
