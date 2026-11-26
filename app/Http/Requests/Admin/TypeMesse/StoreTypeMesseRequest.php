<?php

namespace App\Http\Requests\Admin\TypeMesse;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTypeMesseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nom' => [
                'required',
                'string',
                'max:100',
                Rule::unique('types_messe', 'nom')->where('paroisse_id', $this->user()->paroisse_id),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'offrande' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'actif' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'nom' => 'nom du type de messe',
            'description' => 'description',
            'offrande' => 'offrande indicative',
            'actif' => 'type actif',
        ];
    }
}
