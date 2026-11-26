<?php

namespace App\Http\Requests\Super;

use Illuminate\Foundation\Http\FormRequest;

class UpdateContenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'titre' => ['required', 'string', 'max:150'],
            'corps' => ['required', 'string', 'max:20000'],
        ];
    }
}
