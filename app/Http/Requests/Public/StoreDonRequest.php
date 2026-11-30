<?php

namespace App\Http\Requests\Public;

use App\Models\MoyenPaiement;
use App\Models\Paroisse;
use App\Support\PreuvePaiement;
use App\Support\PublicFormToken;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDonRequest extends FormRequest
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

        return [
            'cause_don_id' => [
                'required',
                'integer',
                Rule::exists('causes_don', 'id')->where(
                    fn ($requete) => $requete->where('paroisse_id', $paroisseId)->where('actif', true)
                ),
            ],
            'montant' => ['required', 'integer', 'min:100', 'max:100000000'],
            'anonyme' => ['sometimes', 'boolean'],
            'nom_donateur' => ['nullable', 'string', 'max:100', 'not_regex:/<[^>]*>/'],
            'moyen_paiement' => ['required', Rule::in(array_keys(MoyenPaiement::TYPES))],
            ...PreuvePaiement::regles($paroisseId, true),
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
    public function attributes(): array
    {
        return [
            'cause_don_id' => 'cause',
            'montant' => 'montant',
            'nom_donateur' => 'nom',
            'moyen_paiement' => 'moyen de paiement',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return PreuvePaiement::messages() + [
            'cause_don_id.required' => 'Choisissez la cause que vous souhaitez soutenir.',
            'cause_don_id.exists' => 'Cette cause n’est plus disponible.',
            'montant.required' => 'Indiquez le montant de votre don.',
            'montant.integer' => 'Le montant doit être un nombre entier en FCFA.',
            'montant.min' => 'Le montant minimum est de 100 FCFA.',
            'moyen_paiement.required' => 'Indiquez le moyen de paiement utilisé.',
        ];
    }
}
