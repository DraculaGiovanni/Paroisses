<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RepondreMessageCureRequest extends FormRequest
{
    public function authorize(): bool
    {
        // L'autorisation fine (paroisse, permission) est faite par la policy dans le contrôleur.
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'reponse' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['reponse' => 'réponse'];
    }
}
