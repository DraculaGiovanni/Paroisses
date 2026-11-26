<?php

namespace App\Services;

use App\Models\CouleurExceptionnelle;
use App\Models\LiturgicalDay;
use App\Support\LiturgicalCalendar;
use App\Support\LiturgicalColors;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;

/**
 * Source unique de la couleur et des célébrations d'un jour :
 * 1. base (liturgical_days, import romcal) ;
 * 2. exceptions propres à la paroisse (CouleurExceptionnelle) ;
 * 3. repli sur l'ancien calcul (LiturgicalCalendar) si la date est absente.
 */
class LiturgicalDayService
{
    public const TIMEZONE = 'Africa/Porto-Novo';

    private const CACHE_TTL = 3600;

    private const FALLBACK_SEASONS = [
        'ordinary' => 'ordinaire',
        'pentecost' => 'paques',
        'easter' => 'paques',
        'palm_sunday' => 'careme',
        'holy_thursday' => 'triduum',
        'good_friday' => 'triduum',
        'holy_saturday' => 'triduum',
        'laetare' => 'careme',
        'lent' => 'careme',
        'gaudete' => 'avent',
        'advent' => 'avent',
        'christmas' => 'noel',
        'baptism' => 'noel',
    ];

    public static function today(): Carbon
    {
        return Carbon::now(self::TIMEZONE)->startOfDay();
    }

    public static function flushCache(): void
    {
        Cache::forever('liturgy:version', self::version() + 1);
    }

    public static function flushParoisseCache(int $paroisseId): void
    {
        Cache::forever("liturgy:paroisse:{$paroisseId}:version", self::paroisseVersion($paroisseId) + 1);
    }

    /**
     * @return array<string, mixed>
     */
    public function forDate(CarbonInterface $date, ?int $paroisseId = null): array
    {
        $day = Carbon::instance($date)->setTimezone(self::TIMEZONE)->startOfDay();
        $month = $this->month($day->year, $day->month, $paroisseId);

        return $month['days'][$day->toDateString()];
    }

    /**
     * Mois complet, calculé avec une requête sur liturgical_days et une sur
     * les exceptions de la paroisse, puis mis en cache.
     *
     * @return array{days: array<string, array<string, mixed>>, seasons: array<int, array<string, mixed>>}
     */
    public function month(int $year, int $month, ?int $paroisseId = null): array
    {
        $key = sprintf(
            'liturgy:v%d:p%s:v%d:%04d-%02d',
            self::version(),
            $paroisseId ?? 'none',
            $paroisseId ? self::paroisseVersion($paroisseId) : 0,
            $year,
            $month,
        );

        return Cache::remember($key, self::CACHE_TTL, fn (): array => $this->buildMonth($year, $month, $paroisseId));
    }

    /**
     * Données communes de la page calendrier (vue publique et vue admin).
     * Le mois demandé (« YYYY-MM ») est ramené dans les années importées.
     *
     * @return array<string, mixed>
     */
    public function calendarProps(?int $paroisseId, ?string $requestedMonth): array
    {
        $today = self::today();
        $years = $this->availableYears();
        $year = $today->year;
        $month = $today->month;

        if ($requestedMonth !== null && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $requestedMonth, $match) === 1) {
            $year = (int) $match[1];
            $month = (int) $match[2];
        }

        if ($years !== null) {
            if ($year < $years['min']) {
                [$year, $month] = [$years['min'], 1];
            } elseif ($year > $years['max']) {
                [$year, $month] = [$years['max'], 12];
            }
        }

        $data = $this->month($year, $month, $paroisseId);

        return [
            'today' => $today->toDateString(),
            'year' => $year,
            'month' => $month,
            'years' => $years,
            'days' => $data['days'],
            'seasons' => $data['seasons'],
        ];
    }

    /**
     * Années couvertes par l'import, pour limiter la navigation.
     *
     * @return array{min: int, max: int}|null
     */
    public function availableYears(): ?array
    {
        return Cache::remember('liturgy:v'.self::version().':years', self::CACHE_TTL, function (): ?array {
            $bounds = LiturgicalDay::query()->selectRaw('min(date) as first_date, max(date) as last_date')->first();

            if ($bounds === null || $bounds->first_date === null) {
                return null;
            }

            return [
                'min' => (int) substr((string) $bounds->first_date, 0, 4),
                'max' => (int) substr((string) $bounds->last_date, 0, 4),
            ];
        });
    }

    /**
     * @return array{days: array<string, array<string, mixed>>, seasons: array<int, array<string, mixed>>}
     */
    private function buildMonth(int $year, int $month, ?int $paroisseId): array
    {
        $start = Carbon::create($year, $month, 1, 0, 0, 0, self::TIMEZONE)->startOfDay();
        $end = $start->copy()->endOfMonth()->startOfDay();

        $stored = LiturgicalDay::query()
            ->whereBetween('date', [$start->toDateString(), $end->copy()->endOfDay()->toDateTimeString()])
            ->get()
            ->keyBy(fn (LiturgicalDay $row): string => $row->date->toDateString());

        $exceptions = $paroisseId === null
            ? collect()
            : CouleurExceptionnelle::forParoisse($paroisseId)
                ->whereBetween('date', [$start->toDateString(), $end->copy()->endOfDay()->toDateTimeString()])
                ->get()
                ->keyBy(fn (CouleurExceptionnelle $row): string => $row->date->toDateString());

        $days = [];
        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
            $dateKey = $cursor->toDateString();
            $base = $stored->has($dateKey)
                ? $this->fromStored($stored->get($dateKey))
                : $this->fromFallback($cursor);

            $days[$dateKey] = $this->applyException($base, $exceptions->get($dateKey));
        }

        return ['days' => $days, 'seasons' => $this->seasonMarkers($days)];
    }

    /**
     * @return array<string, mixed>
     */
    private function fromStored(LiturgicalDay $row): array
    {
        $celebrations = collect($row->celebrations)
            ->map(fn (array $celebration): array => [
                'name' => $celebration['name'],
                'rank' => $celebration['rank'],
                'rank_label' => $celebration['rank_label'],
                'optional' => (bool) ($celebration['optional'] ?? false),
                'local' => false,
            ])
            ->all();

        return $this->payload(
            $row->date->toDateString(),
            $row->season,
            $row->season_label,
            $row->season_week,
            $row->color,
            $row->rank,
            $celebrations,
            $row->cycles ?? [],
            'database',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function fromFallback(Carbon $date): array
    {
        $legacy = LiturgicalCalendar::forDate($date);

        return $this->payload(
            $date->toDateString(),
            self::FALLBACK_SEASONS[$legacy['period']['key']] ?? 'ordinaire',
            $legacy['period']['label'],
            null,
            $legacy['color']['key'],
            'ferie',
            [],
            [],
            'fallback',
        );
    }

    /**
     * @param  array<string, mixed>  $base
     * @return array<string, mixed>
     */
    private function applyException(array $base, ?CouleurExceptionnelle $exception): array
    {
        if ($exception === null) {
            return $base;
        }

        $base['color'] = LiturgicalColors::describe($exception->couleur);
        $base['local'] = true;

        if ($exception->libelle !== null && $exception->libelle !== '') {
            array_unshift($base['celebrations'], [
                'name' => $exception->libelle,
                'rank' => 'locale',
                'rank_label' => 'Fête locale',
                'optional' => false,
                'local' => true,
            ]);
            $base['rank'] = 'locale';
            $base['main_name'] = $exception->libelle;
            $base['period']['label'] = $exception->libelle;
        }

        return $base;
    }

    /**
     * @param  array<int, array<string, mixed>>  $celebrations
     * @param  array<string, mixed>  $cycles
     * @return array<string, mixed>
     */
    private function payload(string $date, string $season, string $seasonLabel, ?int $week, string $color, string $rank, array $celebrations, array $cycles, string $source): array
    {
        return [
            'date' => $date,
            'season' => $season,
            'season_label' => $seasonLabel,
            'season_week' => $week,
            'period' => ['key' => $season, 'label' => $seasonLabel],
            'color' => LiturgicalColors::describe($color),
            'rank' => $rank,
            'main_name' => $celebrations[0]['name'] ?? $seasonLabel,
            'celebrations' => $celebrations,
            'cycles' => $cycles,
            'local' => false,
            'source' => $source,
        ];
    }

    /**
     * Repères discrets : premier jour de chaque temps liturgique du mois.
     *
     * @param  array<string, array<string, mixed>>  $days
     * @return array<int, array{date: string, season: string, label: string}>
     */
    private function seasonMarkers(array $days): array
    {
        $markers = [];
        $previous = null;

        foreach ($days as $dateKey => $day) {
            if ($day['season'] !== $previous) {
                $markers[] = ['date' => $dateKey, 'season' => $day['season'], 'label' => $day['season_label']];
                $previous = $day['season'];
            }
        }

        return $markers;
    }

    private static function version(): int
    {
        return (int) Cache::get('liturgy:version', 1);
    }

    private static function paroisseVersion(int $paroisseId): int
    {
        return (int) Cache::get("liturgy:paroisse:{$paroisseId}:version", 1);
    }
}
