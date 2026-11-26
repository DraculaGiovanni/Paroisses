<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Support\PublicFormToken;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationRule;

class RegisterRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'telephone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s().-]{6,28}$/'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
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

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'email' => 'adresse e-mail',
            'telephone' => 'téléphone',
            'password' => 'mot de passe',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reference_colis.prohibited' => 'Ce champ doit rester vide.',
            'telephone.regex' => 'Le numéro de téléphone est invalide.',
            'form_token.required' => 'Ce formulaire a expiré. Veuillez réessayer.',
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
