<?php

namespace App\Http\Requests\Public;

use App\Models\DemandeSacrement;
use App\Support\PublicFormToken;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDemandeSacrementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(DemandeSacrement::TYPES))],
            'nom_demandeur' => ['required', 'string', 'max:100', 'not_regex:/<[^>]*>/'],
            'telephone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s().-]{6,28}[0-9]$/'],
            'nom_concerne' => ['nullable', 'string', 'max:100', 'not_regex:/<[^>]*>/'],
            'date_souhaitee' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.CarbonImmutable::today('Africa/Porto-Novo')->toDateString()],
            'message' => ['nullable', 'string', 'max:1000', 'not_regex:/<[^>]*>/'],
            'reference_colis' => ['prohibited'],
            'form_token' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! PublicFormToken::isValid((string) $value)) {
                        $fail('Le formulaire a expiré. Rechargez la page puis réessayez.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Choisissez le sacrement demandé.',
            'nom_demandeur.required' => 'Votre nom est obligatoire.',
            'telephone.required' => 'Votre téléphone est obligatoire pour que la paroisse puisse vous joindre.',
            'telephone.regex' => 'Le numéro de téléphone n’est pas valide.',
            'date_souhaitee.after_or_equal' => 'La date souhaitée doit être aujourd’hui ou dans le futur.',
            '*.not_regex' => 'Le texte ne doit pas contenir de balises HTML.',
        ];
    }
}
