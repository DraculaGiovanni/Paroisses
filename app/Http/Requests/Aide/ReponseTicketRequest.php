<?php

namespace App\Http\Requests\Aide;

use App\Support\PreuvePaiement;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Réponse à un ticket, par le demandeur ou par le support (même validation).
 */
class ReponseTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:2', 'max:5000'],
            'interne' => ['sometimes', 'boolean'],
            ...self::reglesCaptures(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function reglesCaptures(): array
    {
        return [
            'captures' => ['nullable', 'array', 'max:'.config('support.captures_max')],
            'captures.*' => ['file', 'mimes:'.implode(',', PreuvePaiement::EXTENSIONS), 'max:'.config('support.capture_taille_ko')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'message.required' => 'Écrivez votre message.',
            'captures.max' => 'Vous pouvez joindre '.config('support.captures_max').' captures au maximum.',
            'captures.*.mimes' => 'Les captures doivent être des images.',
            'captures.*.max' => 'Chaque capture doit peser 5 Mo au plus.',
        ];
    }
}
