<?php

namespace App\Http\Requests\Admin\RendezVous;

use App\Models\RendezVous;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class RefuserRendezVousRequest extends FormRequest
{
    public function authorize(): bool
    {
        $rendezVous = $this->route('rendez_vous');

        return $rendezVous instanceof RendezVous && Gate::allows('update', $rendezVous);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'motif_refus' => ['required', 'string', 'max:200'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['motif_refus' => 'motif du refus'];
    }
}
