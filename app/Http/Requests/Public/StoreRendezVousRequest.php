<?php

namespace App\Http\Requests\Public;

use App\Support\PublicFormToken;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationRule;

class StoreRendezVousRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'creneau_id' => ['required', 'integer', 'exists:creneaux,id'],
            'date_rdv' => ['required', 'date', 'after_or_equal:today'],
            'motif' => ['nullable', 'string', 'max:500'],
            'reference_colis' => ['prohibited'],
            'form_token' => [
                'required',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! PublicFormToken::isValid($value)) {
                        $fail('Ce formulaire a expiré. Veuillez réessayer.');
                    }
                },
            ],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'creneau_id' => 'créneau',
            'date_rdv' => 'date',
            'motif' => 'motif',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reference_colis.prohibited' => 'Ce champ doit rester vide.',
            'form_token.required' => 'Ce formulaire a expiré. Veuillez réessayer.',
        ];
    }
}
