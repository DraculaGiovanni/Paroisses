<?php

namespace App\Http\Requests\Aide;

use App\Models\TicketSupport;
use App\Support\PreuvePaiement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('creer', TicketSupport::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'categorie' => ['required', Rule::in(array_keys(config('support.categories')))],
            'priorite' => ['required', Rule::in(array_keys(config('support.priorites')))],
            'sujet' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'depuis' => ['nullable', 'string', 'max:200'],
            ...ReponseTicketRequest::reglesCaptures(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sujet.required' => 'Donnez un titre court à votre demande.',
            'sujet.min' => 'Le titre est trop court.',
            'description.required' => 'Décrivez votre problème.',
            'description.min' => 'Ajoutez quelques détails (10 caractères au moins).',
            'captures.max' => 'Vous pouvez joindre '.config('support.captures_max').' captures au maximum.',
            'captures.*.mimes' => 'Les captures doivent être des images ('.implode(', ', PreuvePaiement::EXTENSIONS).').',
            'captures.*.max' => 'Chaque capture doit peser 5 Mo au plus.',
        ];
    }
}
