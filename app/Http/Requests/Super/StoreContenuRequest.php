<?php

namespace App\Http\Requests\Super;

use App\Models\Contenu;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'categorie' => ['required', 'string', Rule::in(Contenu::CATEGORIES_CREABLES)],
            'titre' => ['required', 'string', 'max:150'],
            'corps' => ['required', 'string', 'max:20000'],
        ];
    }
}
