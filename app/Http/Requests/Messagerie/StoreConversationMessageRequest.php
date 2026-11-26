<?php

namespace App\Http\Requests\Messagerie;

use App\Support\PiecesJointes;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StoreConversationMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'corps' => ['nullable', 'string', 'max:4000'],
            'fichier' => ['nullable', 'file', 'max:'.config('messagerie.taille_max_ko')],
            'vocal' => ['nullable', 'boolean'],
            'duree' => ['nullable', 'integer', 'min:0', 'max:'.config('messagerie.duree_max_vocal')],
            'reponse_a_id' => ['nullable', 'integer'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $corps = trim((string) $this->input('corps'));

                if ($corps === '' && ! $this->hasFile('fichier')) {
                    $validator->errors()->add('corps', 'Écrivez un message ou joignez un fichier.');
                }

                $fichier = $this->file('fichier');

                if ($fichier !== null && PiecesJointes::estRefusee($fichier->getClientOriginalName())) {
                    $validator->errors()->add('fichier', 'Ce type de fichier n’est pas accepté pour des raisons de sécurité.');
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'fichier.max' => 'Le fichier est trop volumineux (maximum '.intdiv((int) config('messagerie.taille_max_ko'), 1024).' Mo).',
            'fichier.uploaded' => 'Le fichier n’a pas pu être envoyé : il dépasse sans doute la taille autorisée.',
            'corps.max' => 'Le message est trop long (4 000 caractères au maximum).',
        ];
    }
}
