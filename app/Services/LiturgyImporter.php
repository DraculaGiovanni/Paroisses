<?php

namespace App\Services;

use App\Models\LiturgicalDay;
use App\Support\LiturgicalColors;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LiturgyImporter
{
    private const CHUNK_SIZE = 100;

    /**
     * Importe un fichier JSON généré par tools/romcal. Idempotent : une date
     * déjà présente est mise à jour, jamais dupliquée.
     */
    public function importFile(string $path): int
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException('fichier introuvable ou illisible.');
        }

        $payload = json_decode((string) file_get_contents($path), true);

        return $this->import(is_array($payload) ? $payload : []);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function import(array $payload): int
    {
        $days = $payload['days'] ?? null;

        if (! is_array($days) || $days === []) {
            throw new InvalidArgumentException('JSON invalide : aucune clé « days ».');
        }

        $now = now();
        $rows = [];

        foreach ($days as $day) {
            if (! is_array($day) || ! isset($day['date'], $day['season'], $day['color'], $day['celebrations'])) {
                throw new InvalidArgumentException('JSON invalide : jour incomplet.');
            }

            if (! in_array($day['color'], LiturgicalColors::KEYS, true)) {
                throw new InvalidArgumentException("Couleur inconnue « {$day['color']} » le {$day['date']}.");
            }

            $rows[] = [
                'date' => $day['date'],
                'season' => $day['season'],
                'season_label' => $day['season_label'] ?? $day['season'],
                'season_week' => $day['season_week'] ?? null,
                'color' => $day['color'],
                'rank' => $day['rank'] ?? 'ferie',
                'celebrations' => json_encode($day['celebrations'], JSON_UNESCAPED_UNICODE),
                'cycles' => json_encode($day['cycles'] ?? null),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::transaction(function () use ($rows): void {
            foreach (array_chunk($rows, self::CHUNK_SIZE) as $chunk) {
                LiturgicalDay::query()->upsert(
                    $chunk,
                    ['date'],
                    ['season', 'season_label', 'season_week', 'color', 'rank', 'celebrations', 'cycles', 'updated_at'],
                );
            }
        });

        LiturgicalDayService::flushCache();

        return count($rows);
    }
}
