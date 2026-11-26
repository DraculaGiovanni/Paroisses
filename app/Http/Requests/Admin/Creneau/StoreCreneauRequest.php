<?php

namespace App\Http\Requests\Admin\Creneau;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreCreneauRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Un créneau est soit ponctuel, soit récurrent, jamais les deux. */
    private function exclusivite(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $autre = $attribute === 'date' ? 'jour_semaine' : 'date';

            if ($value !== null && $this->input($autre) !== null) {
                $fail('Un créneau ne peut pas être à la fois ponctuel et récurrent.');
            }
        };
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'date' => ['nullable', 'date', 'after_or_equal:today', 'required_without:jour_semaine', $this->exclusivite()],
            'jour_semaine' => ['nullable', 'integer', 'between:1,7', 'required_without:date', $this->exclusivite()],
            'heure_debut' => ['required', 'date_format:H:i'],
            'heure_fin' => ['nullable', 'date_format:H:i', 'after:heure_debut'],
            'lieu' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
            'actif' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'date' => 'date',
            'jour_semaine' => 'jour de la semaine',
            'heure_debut' => 'heure de début',
            'heure_fin' => 'heure de fin',
            'lieu' => 'lieu',
            'note' => 'note',
            'actif' => 'créneau actif',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'date.required_without' => 'Choisissez une date ou un jour récurrent.',
            'jour_semaine.required_without' => 'Choisissez une date ou un jour récurrent.',
            'date.prohibited_with' => 'Un créneau ne peut pas être à la fois ponctuel et récurrent.',
            'jour_semaine.prohibited_with' => 'Un créneau ne peut pas être à la fois ponctuel et récurrent.',
            'heure_fin.after' => 'L’heure de fin doit être postérieure à l’heure de début.',
        ];
    }
}
