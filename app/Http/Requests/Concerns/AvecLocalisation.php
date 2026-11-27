<?php

namespace App\Http\Requests\Concerns;

use App\Support\Localisation;
use InvalidArgumentException;

trait AvecLocalisation
{
    /** @var array{latitude: float, longitude: float, ville: ?string, adresse: ?string}|null */
    private ?array $localisationAnalysee = null;

    /**
     * Règle de validation du champ « localisation » (Plus Code, adresse, ville).
     */
    protected function regleLocalisation(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if (! is_string($value) || trim($value) === '') {
                return;
            }

            try {
                $this->localisationAnalysee = Localisation::analyser($value);
            } catch (InvalidArgumentException $exception) {
                $fail($exception->getMessage());
            }
        };
    }

    /**
     * Colonnes de la paroisse déduites de la localisation saisie.
     *
     * @return array{latitude: float, longitude: float, ville: ?string, adresse: ?string}|array{}
     */
    public function colonnesLocalisation(): array
    {
        return $this->localisationAnalysee ?? [];
    }
}
