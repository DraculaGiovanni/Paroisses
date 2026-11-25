<?php

namespace App\Http\Requests\Public;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StorePushSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'device_id' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
            'endpoint' => [
                'required',
                'string',
                'max:512',
                'url',
                'starts_with:https://',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $host = strtolower((string) parse_url((string) $value, PHP_URL_HOST));

                    if ($host === '') {
                        $fail('L\'adresse de notification n\'est pas valide.');

                        return;
                    }

                    foreach (config('webpush.allowed_hosts', []) as $pattern) {
                        if (Str::is($pattern, $host)) {
                            return;
                        }
                    }

                    $fail('Le service de notification de ce navigateur n\'est pas pris en charge.');
                },
            ],
            'p256dh' => ['required', 'string', 'max:255'],
            'auth' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'device_id' => 'identifiant de l\'appareil',
            'endpoint' => 'adresse de notification',
            'p256dh' => 'clé de chiffrement',
            'auth' => 'clé d\'authentification',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'device_id.required' => 'L\'identifiant de l\'appareil est obligatoire.',
            'device_id.regex' => 'L\'identifiant de l\'appareil n\'est pas valide.',
            'endpoint.required' => 'L\'adresse de notification est obligatoire.',
            'endpoint.url' => 'L\'adresse de notification n\'est pas valide.',
            'endpoint.starts_with' => 'L\'adresse de notification doit être sécurisée (HTTPS).',
            'p256dh.required' => 'La clé de chiffrement est obligatoire.',
            'auth.required' => 'La clé d\'authentification est obligatoire.',
        ];
    }
}
