<?php

namespace Tests\Feature;

use App\Models\CouleurExceptionnelle;
use App\Models\LiturgicalDay;
use App\Models\Paroisse;
use App\Services\LiturgicalDayService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LiturgyImportAndColorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $color = 'rouge'): array
    {
        return [
            'calendar' => 'france',
            'days' => [
                [
                    'date' => '2026-12-08',
                    'season' => 'avent',
                    'season_label' => 'Avent',
                    'season_week' => 2,
                    'color' => $color,
                    'rank' => 'solennite',
                    'celebrations' => [[
                        'name' => 'Immaculée Conception',
                        'rank' => 'solennite',
                        'rank_label' => 'Solennité',
                        'optional' => false,
                    ]],
                    'cycles' => ['sunday' => 'A', 'weekday' => '1', 'psalter' => '2'],
                ],
            ],
        ];
    }

    private function writeJson(array $payload): string
    {
        $path = tempnam(sys_get_temp_dir(), 'liturgie');
        file_put_contents($path, json_encode($payload));

        return $path;
    }

    public function test_import_is_idempotent_and_updates_existing_dates(): void
    {
        $path = $this->writeJson($this->payload());

        $this->artisan('liturgy:import', ['fichier' => [$path]])->assertSuccessful();
        $this->artisan('liturgy:import', ['fichier' => [$path]])->assertSuccessful();

        $this->assertSame(1, LiturgicalDay::count());

        $this->artisan('liturgy:import', ['fichier' => [$this->writeJson($this->payload('blanc'))]])->assertSuccessful();

        $this->assertSame(1, LiturgicalDay::count());
        $this->assertSame('blanc', LiturgicalDay::first()->color);
        $this->assertSame('Immaculée Conception', LiturgicalDay::first()->celebrations[0]['name']);
    }

    public function test_import_rejects_invalid_file_without_writing(): void
    {
        $this->artisan('liturgy:import', ['fichier' => [$this->writeJson(['days' => [['date' => '2026-01-01']]])]])
            ->assertFailed();
        $this->artisan('liturgy:import', ['fichier' => [$this->writeJson($this->payload('bleu'))]])
            ->assertFailed();
        $this->artisan('liturgy:import', ['fichier' => ['/inexistant.json']])->assertFailed();

        $this->assertSame(0, LiturgicalDay::count());
    }

    public function test_shipped_romcal_json_files_are_importable(): void
    {
        $files = glob(database_path('liturgy/liturgie-*.json'));
        $this->assertNotEmpty($files);

        $this->artisan('liturgy:import', ['fichier' => $files])->assertSuccessful();

        $this->assertGreaterThan(1000, LiturgicalDay::count());
        $this->assertSame('triduum', LiturgicalDay::whereDate('date', '2026-04-03')->value('season'));
    }

    public function test_color_is_read_from_database_first(): void
    {
        LiturgicalDay::factory()->create(['date' => '2026-12-08', 'color' => 'blanc', 'season' => 'avent', 'season_label' => 'Avent']);

        $day = app(LiturgicalDayService::class)->forDate(Carbon::parse('2026-12-08'));

        $this->assertSame('blanc', $day['color']['key']);
        $this->assertSame('database', $day['source']);
    }

    public function test_color_falls_back_to_legacy_calculation_when_date_is_missing(): void
    {
        $day = app(LiturgicalDayService::class)->forDate(Carbon::parse('2026-02-18'));

        $this->assertSame('fallback', $day['source']);
        $this->assertSame('violet', $day['color']['key']);
        $this->assertSame('careme', $day['season']);
    }

    public function test_parish_exception_overrides_database_color_and_is_isolated(): void
    {
        $paroisseA = Paroisse::factory()->create();
        $paroisseB = Paroisse::factory()->create();
        LiturgicalDay::factory()->create(['date' => '2026-06-10', 'color' => 'vert']);
        CouleurExceptionnelle::create([
            'paroisse_id' => $paroisseA->id,
            'date' => '2026-06-10',
            'couleur' => 'rouge',
            'libelle' => 'Fête patronale',
        ]);

        $service = app(LiturgicalDayService::class);
        $date = Carbon::parse('2026-06-10');

        $a = $service->forDate($date, $paroisseA->id);
        $this->assertSame('rouge', $a['color']['key']);
        $this->assertSame('Fête patronale', $a['celebrations'][0]['name']);
        $this->assertTrue($a['local']);

        $b = $service->forDate($date, $paroisseB->id);
        $this->assertSame('vert', $b['color']['key']);
        $this->assertFalse($b['local']);

        $this->assertSame('vert', $service->forDate($date)['color']['key']);
    }

    public function test_new_exception_is_visible_despite_cache(): void
    {
        $paroisse = Paroisse::factory()->create();
        $service = app(LiturgicalDayService::class);
        $date = Carbon::parse('2026-06-10');

        $this->assertFalse($service->forDate($date, $paroisse->id)['local']);

        CouleurExceptionnelle::create([
            'paroisse_id' => $paroisse->id,
            'date' => '2026-06-10',
            'couleur' => 'rose',
        ]);

        $this->assertSame('rose', $service->forDate($date, $paroisse->id)['color']['key']);
    }

    public function test_today_is_computed_in_porto_novo_timezone(): void
    {
        // 23h30 UTC le 31/12 = 00h30 le 1er janvier à Porto-Novo (UTC+1).
        Carbon::setTestNow(Carbon::parse('2026-12-31 23:30:00', 'UTC'));

        $this->assertSame('2027-01-01', LiturgicalDayService::today()->toDateString());
    }

    public function test_month_is_served_with_a_single_liturgical_query_then_cached(): void
    {
        LiturgicalDay::factory()->create(['date' => '2026-03-10']);
        $service = app(LiturgicalDayService::class);
        $service->availableYears();

        DB::enableQueryLog();
        $service->month(2026, 3);
        $cold = count(DB::getQueryLog());
        DB::flushQueryLog();
        $service->month(2026, 3);
        $warm = count(DB::getQueryLog());

        $this->assertSame(1, $cold);
        $this->assertSame(0, $warm);
    }
}
