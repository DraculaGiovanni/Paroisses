<?php

namespace App\Services;

use App\Models\AelfReading;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Lectures du jour via l'API AELF (api.aelf.org), avec cache en base par date
 * et par zone : un seul appel externe par jour, repli silencieux si l'API est
 * indisponible (la page affiche alors un message discret, jamais une erreur).
 */
class AelfReadingsService
{
    private const ALLOWED_TAGS = '<p><br><em><strong><i><b><sup><sub>';

    /**
     * @return array{zone: string, name: string|null, readings: array<int, array{type: string, title: string, reference: string|null, content: string}>, stale: bool}|null
     */
    public function forDate(CarbonInterface $date): ?array
    {
        $zone = (string) config('liturgy.aelf.zone', 'afrique');
        $day = $date->toDateString();
        $cached = AelfReading::query()->whereDate('date', $day)->where('zone', $zone)->first();

        if ($cached !== null && ! $this->isExpired($cached, $day)) {
            return $this->present($cached, false);
        }

        $payload = $this->fetch($day, $zone);

        if ($payload === null) {
            return $cached !== null ? $this->present($cached, true) : null;
        }

        $stored = $cached ?? new AelfReading(['date' => $day, 'zone' => $zone]);
        $stored->fill(['payload' => $payload, 'fetched_at' => now()])->save();

        return $this->present($stored, false);
    }

    private function isExpired(AelfReading $reading, string $day): bool
    {
        if ($day < now(LiturgicalDayService::TIMEZONE)->toDateString()) {
            return false;
        }

        return $reading->fetched_at->lt(now()->subMinutes((int) config('liturgy.aelf.ttl_minutes', 720)));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetch(string $day, string $zone): ?array
    {
        try {
            $response = Http::timeout((int) config('liturgy.aelf.timeout', 5))
                ->acceptJson()
                ->get(rtrim((string) config('liturgy.aelf.base_url'), '/')."/messes/{$day}/{$zone}");
        } catch (Throwable) {
            return null;
        }

        $mass = $response->successful() ? ($response->json('messes.0') ?? null) : null;

        if (! is_array($mass) || empty($mass['lectures']) || ! is_array($mass['lectures'])) {
            return null;
        }

        $readings = [];
        foreach ($mass['lectures'] as $lecture) {
            if (! is_array($lecture) || empty($lecture['contenu'])) {
                continue;
            }

            $readings[] = [
                'type' => (string) ($lecture['type'] ?? 'lecture'),
                'title' => trim(strip_tags((string) ($lecture['titre'] ?? ''))),
                'reference' => isset($lecture['ref']) ? trim(strip_tags((string) $lecture['ref'])) : null,
                'content' => $this->sanitize((string) $lecture['contenu']),
            ];
        }

        if ($readings === []) {
            return null;
        }

        return [
            'name' => isset($mass['nom']) ? trim(strip_tags((string) $mass['nom'])) : null,
            'readings' => $readings,
        ];
    }

    /**
     * Ne garde que le balisage de mise en forme, sans aucun attribut.
     */
    private function sanitize(string $html): string
    {
        $clean = strip_tags($html, self::ALLOWED_TAGS);

        return (string) preg_replace('/<(\w+)\s[^>]*>/', '<$1>', $clean);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(AelfReading $reading, bool $stale): array
    {
        return [
            'zone' => $reading->zone,
            'name' => $reading->payload['name'] ?? null,
            'readings' => $reading->payload['readings'] ?? [],
            'stale' => $stale,
        ];
    }
}
