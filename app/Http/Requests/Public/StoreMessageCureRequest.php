<?php

namespace App\Http\Requests\Public;

use App\Support\PublicFormToken;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationRule;

class StoreMessageCureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:1000'],
            'anonyme' => ['boolean'],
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
            'message' => 'message',
            'anonyme' => 'envoi anonyme',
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
