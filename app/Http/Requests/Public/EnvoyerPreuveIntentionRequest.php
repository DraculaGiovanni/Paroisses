<?php

namespace App\Http\Requests\Public;

use App\Models\IntentionMesse;
use App\Models\Paroisse;
use App\Support\IntentionCode;
use App\Support\PreuvePaiement;
use App\Support\PublicFormToken;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class EnvoyerPreuveIntentionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        PreuvePaiement::completerReferenceDepuisSms($this);
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $paroisse = $this->route('paroisse');
        $paroisseId = $paroisse instanceof Paroisse ? $paroisse->id : 0;

        $code = IntentionCode::normalize((string) $this->input('code_suivi'));
        $intentionId = IntentionMesse::query()
            ->withoutGlobalScopes()
            ->where('paroisse_id', $paroisseId)
            ->where('code_suivi', $code)
            ->value('id');

        return [
            'code_suivi' => ['required', 'string', 'size:10', 'regex:/^[23456789ABCDEFGHJKMNPQRSTUVWXYZ]{10}$/i'],
            ...PreuvePaiement::regles($paroisseId, true, $intentionId),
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
        return PreuvePaiement::messages() + [
            'code_suivi.regex' => 'Le code de suivi n’est pas valide.',
        ];
    }
}
