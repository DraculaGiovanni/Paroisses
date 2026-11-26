<?php

namespace Tests\Feature;

use App\Models\AelfReading;
use App\Models\Paroisse;
use App\Services\AelfReadingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class LecturesAelfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['liturgy.aelf.zone' => 'afrique']);
        Carbon::setTestNow(Carbon::parse('2026-11-26 08:00:00', 'Africa/Porto-Novo'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    private function aelfResponse(): array
    {
        return ['messes' => [[
            'nom' => 'Jeudi de la 34e semaine',
            'lectures' => [
                ['type' => 'lecture_1', 'titre' => 'Première lecture', 'ref' => 'Ap 18, 1', 'contenu' => '<p onclick="x()">Texte<script>alert(1)</script></p>'],
                ['type' => 'evangile', 'titre' => 'Évangile', 'ref' => 'Lc 21, 20', 'contenu' => '<p>Jésus disait</p>'],
            ],
        ]]];
    }

    public function test_one_external_call_per_day_and_zone_then_served_from_database(): void
    {
        Http::fake(['api.aelf.org/*' => Http::response($this->aelfResponse())]);
        $service = app(AelfReadingsService::class);

        $first = $service->forDate(Carbon::today('Africa/Porto-Novo'));
        $second = $service->forDate(Carbon::today('Africa/Porto-Novo'));

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/messes/2026-11-26/afrique'));
        $this->assertSame(1, AelfReading::count());
        $this->assertSame($first, $second);
        $this->assertCount(2, $first['readings']);
    }

    public function test_html_is_sanitized_before_storage(): void
    {
        Http::fake(['api.aelf.org/*' => Http::response($this->aelfResponse())]);

        $result = app(AelfReadingsService::class)->forDate(Carbon::today('Africa/Porto-Novo'));

        $this->assertStringNotContainsString('onclick', $result['readings'][0]['content']);
        $this->assertStringNotContainsString('<script', $result['readings'][0]['content']);
    }

    public function test_expired_entry_is_refreshed_for_today(): void
    {
        Http::fake(['api.aelf.org/*' => Http::response($this->aelfResponse())]);
        AelfReading::create([
            'date' => '2026-11-26',
            'zone' => 'afrique',
            'payload' => ['name' => 'Ancien', 'readings' => []],
            'fetched_at' => now()->subDay(),
        ]);

        $result = app(AelfReadingsService::class)->forDate(Carbon::today('Africa/Porto-Novo'));

        Http::assertSentCount(1);
        $this->assertSame('Jeudi de la 34e semaine', $result['name']);
        $this->assertSame(1, AelfReading::count());
    }

    public function test_stale_copy_is_served_when_api_is_down(): void
    {
        Http::fake(['api.aelf.org/*' => Http::response('', 500)]);
        AelfReading::create([
            'date' => '2026-11-26',
            'zone' => 'afrique',
            'payload' => ['name' => 'Copie', 'readings' => [['type' => 'evangile', 'title' => 'É', 'reference' => null, 'content' => '<p>x</p>']]],
            'fetched_at' => now()->subDay(),
        ]);

        $result = app(AelfReadingsService::class)->forDate(Carbon::today('Africa/Porto-Novo'));

        $this->assertTrue($result['stale']);
        $this->assertSame('Copie', $result['name']);
    }

    public function test_page_never_errors_when_api_is_unreachable_and_shows_source(): void
    {
        Http::fake(fn () => throw new ConnectionException('hors ligne'));
        $paroisse = Paroisse::factory()->create();

        $this->get(route('paroisse.lectures', $paroisse))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Public/Lectures')
                ->where('lectures', null)
                ->where('source.nom', 'AELF')
                ->where('date', '2026-11-26'));
    }

    public function test_invalid_date_falls_back_to_today(): void
    {
        Http::fake(['api.aelf.org/*' => Http::response($this->aelfResponse())]);
        $paroisse = Paroisse::factory()->create();

        $this->get(route('paroisse.lectures', [$paroisse, 'date' => '2026-02-31']))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('date', '2026-11-26'));
    }
}
