<?php

namespace Tests\Feature;

use App\Models\CouleurExceptionnelle;
use App\Models\Horaire;
use App\Models\LiturgicalDay;
use App\Models\Paroisse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CalendrierLiturgiqueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Carbon::setTestNow(Carbon::parse('2026-11-26 08:00:00', 'Africa/Porto-Novo'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_public_calendar_shows_current_month_with_today_in_porto_novo(): void
    {
        $paroisse = Paroisse::factory()->create();
        LiturgicalDay::factory()->create(['date' => '2026-11-26']);
        LiturgicalDay::factory()->create(['date' => '2027-12-31']);

        $this->get(route('paroisse.calendrier', $paroisse))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Public/Calendrier')
                ->where('calendrier.today', '2026-11-26')
                ->where('calendrier.year', 2026)
                ->where('calendrier.month', 11)
                ->has('calendrier.days', 30)
                ->where('calendrier.years', ['min' => 2026, 'max' => 2027]));
    }

    public function test_requested_month_is_clamped_to_imported_years(): void
    {
        $paroisse = Paroisse::factory()->create();
        LiturgicalDay::factory()->create(['date' => '2026-11-26']);

        $this->get(route('paroisse.calendrier', [$paroisse, 'mois' => '2031-05']))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('calendrier.year', 2026)->where('calendrier.month', 12));

        $this->get(route('paroisse.calendrier', [$paroisse, 'mois' => 'nimportequoi']))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('calendrier.month', 11));
    }

    public function test_local_exceptions_and_schedules_do_not_leak_between_parishes(): void
    {
        $paroisseA = Paroisse::factory()->create();
        $paroisseB = Paroisse::factory()->create();
        CouleurExceptionnelle::create([
            'paroisse_id' => $paroisseA->id,
            'date' => '2026-11-10',
            'couleur' => 'rouge',
            'libelle' => 'Fête patronale A',
        ]);
        Horaire::factory()->create(['paroisse_id' => $paroisseA->id, 'type' => 'messe', 'lieu' => 'Chapelle A', 'actif' => true]);

        $this->get(route('paroisse.calendrier', $paroisseB))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('calendrier.days.2026-11-10.local', false)
                ->has('horaires', 0));

        $this->get(route('paroisse.calendrier', $paroisseA))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('calendrier.days.2026-11-10.local', true)
                ->where('calendrier.days.2026-11-10.main_name', 'Fête patronale A')
                ->has('horaires', 1));
    }

    public function test_admin_calendar_is_scoped_to_the_user_parish(): void
    {
        $paroisseA = Paroisse::factory()->create();
        $paroisseB = Paroisse::factory()->create();
        CouleurExceptionnelle::create([
            'paroisse_id' => $paroisseB->id,
            'date' => '2026-11-10',
            'couleur' => 'rouge',
            'libelle' => 'Fête de B',
        ]);
        $admin = User::factory()->admin()->create(['paroisse_id' => $paroisseA->id]);

        $this->actingAs($admin)
            ->get(route('admin.calendrier.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Calendrier/Index')
                ->where('calendrier.days.2026-11-10.local', false)
                ->where('peutGererExceptions', true));
    }

    public function test_admin_calendar_requires_authentication_and_a_parish(): void
    {
        $this->get(route('admin.calendrier.index'))->assertRedirect();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('admin.calendrier.index'))
            ->assertForbidden();
    }
}
