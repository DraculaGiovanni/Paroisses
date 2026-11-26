<?php

namespace App\Http\Requests\Admin\TypeMesse;

use Illuminate\Validation\Rule;

class UpdateTypeMesseRequest extends StoreTypeMesseRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['nom'] = [
            'required',
            'string',
            'max:100',
            Rule::unique('types_messe', 'nom')
                ->where('paroisse_id', $this->user()->paroisse_id)
                ->ignore($this->route('type_messe')?->id),
        ];

        return $rules;
    }
}
