<?php

namespace App\Http\Requests\Admin\Intention;

use App\Models\IntentionMesse;
use App\Models\TypeMesse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ExportIntentionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewAny', IntentionMesse::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'format' => ['required', Rule::in(['pdf', 'docx'])],
            'debut' => ['nullable', 'date'],
            'fin' => ['nullable', 'date', 'after_or_equal:debut'],
            'statut' => ['nullable', Rule::in(array_keys(IntentionMesse::STATUTS))],
            'type' => [
                'nullable',
                Rule::in(array_merge(
                    array_keys(IntentionMesse::TYPES),
                    TypeMesse::forParoisse((int) ($this->user()->paroisse_id ?? 0))
                        ->pluck('id')
                        ->map(fn ($id): string => (string) $id)
                        ->all()
                )),
            ],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'format' => 'format',
            'debut' => 'date de début',
            'fin' => 'date de fin',
            'statut' => 'statut',
            'type' => 'type de messe',
        ];
    }
}
