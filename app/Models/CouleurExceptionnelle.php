<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParoisse;
use App\Services\LiturgicalDayService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CouleurExceptionnelle extends Model
{
    use BelongsToParoisse, HasFactory;

    protected $table = 'couleurs_exceptionnelles';

    protected $fillable = [
        'paroisse_id',
        'date',
        'couleur',
        'libelle',
    ];

    protected static function booted(): void
    {
        $flush = static function (CouleurExceptionnelle $exception): void {
            LiturgicalDayService::flushParoisseCache((int) $exception->paroisse_id);
        };

        static::saved($flush);
        static::deleted($flush);
    }

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }
}
