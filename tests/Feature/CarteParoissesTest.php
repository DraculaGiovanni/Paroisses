<?php

namespace Tests\Feature;

use App\Models\Horaire;
use App\Models\Paroisse;
use App\Support\Distance;
use App\Support\ProchainesMesses;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CarteParoissesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-26 08:00:00', 'Africa/Porto-Novo'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_distance_helper_uses_the_haversine_formula(): void
    {
        $this->assertSame(0.0, round(Distance::km(6.5, 2.5, 6.5, 2.5), 1));
        $this->assertGreaterThan(100.0, Distance::km(6.5, 2.5, 7.5, 2.5));
    }

    public function test_next_masses_are_sorted_and_never_in_the_past(): void
    {
        $paroisse = Paroisse::factory()->create();

        Horaire::factory()->create([
            'paroisse_id' => $paroisse->id,
            'jour_semaine' => 4,
            'heure' => '07:00',
            'type' => 'messe',
        ]);
        Horaire::factory()->create([
            'paroisse_id' => $paroisse->id,
            'jour_semaine' => 5,
            'heure' => '09:00',
            'type' => 'messe',
            'lieu' => 'Cathédrale',
        ]);
        Horaire::factory()->create([
            'paroisse_id' => $paroisse->id,
            'jour_semaine' => 5,
            'heure' => '10:30',
            'type' => 'confession',
        ]);
        Horaire::factory()->create([
            'paroisse_id' => $paroisse->id,
            'jour_semaine' => 5,
            'heure' => '08:00',
            'type' => 'messe',
            'valide_au' => Carbon::yesterday('Africa/Porto-Novo')->toDateString(),
        ]);

        $messes = ProchainesMesses::pourParoisse($paroisse->id);

        $this->assertSame('09:00', $messes[0]['heure']);
        $this->assertSame('Cathédrale', $messes[0]['lieu']);
        $this->assertSame(Carbon::tomorrow('Africa/Porto-Novo')->toDateString(), $messes[0]['date']);
        $this->assertSame([], array_values(array_filter(
            $messes,
            static fn (array $messe): bool => $messe['date'] === Carbon::today('Africa/Porto-Novo')->toDateString()
        )));
    }

    public function test_admin_can_save_a_city_and_map_coordinates(): void
    {
        $paroisse = Paroisse::factory()->create();

        $this->actingAsAdmin($paroisse)
            ->post(route('admin.paroisse.update'), [
                '_method' => 'PUT',
                'nom' => $paroisse->nom,
                'diocese' => $paroisse->diocese,
                'ville' => 'Cotonou',
                'adresse' => 'Place de l’Église',
                'latitude' => '6.36210000',
                'longitude' => '2.42910000',
            ])->assertRedirect();

        $paroisse->refresh();
        $this->assertSame('Cotonou', $paroisse->ville);
        $this->assertSame(6.3621, $paroisse->latitude);
        $this->assertSame(2.4291, $paroisse->longitude);

        $props = $this->actingAsAdmin($paroisse)
            ->get(route('admin.paroisse.edit'))
            ->viewData('page')['props'];

        $this->assertSame('Cotonou', $props['paroisse']['ville']);
    }

    public function test_invalid_coordinates_are_rejected(): void
    {
        $paroisse = Paroisse::factory()->create();

        $this->actingAsAdmin($paroisse)
            ->post(route('admin.paroisse.update'), [
                '_method' => 'PUT',
                'nom' => $paroisse->nom,
                'latitude' => '95',
                'longitude' => '2.4',
            ])->assertSessionHasErrors('latitude');

        $this->actingAsAdmin($paroisse)
            ->post(route('admin.paroisse.update'), [
                '_method' => 'PUT',
                'nom' => $paroisse->nom,
                'latitude' => '6.3',
                'longitude' => '200',
            ])->assertSessionHasErrors('longitude');

        $this->assertNull($paroisse->fresh()->latitude);
    }

    public function test_public_map_sorts_by_distance_and_hides_past_masses(): void
    {
        $pres = Paroisse::factory()->create([
            'nom' => 'Saint-Pierre',
            'ville' => 'Cotonou',
            'latitude' => 6.3621,
            'longitude' => 2.4291,
        ]);
        $loin = Paroisse::factory()->create([
            'nom' => 'Sainte-Anne',
            'ville' => 'Parakou',
            'latitude' => 9.3365,
            'longitude' => 2.6292,
        ]);
        Horaire::factory()->create([
            'paroisse_id' => $pres->id,
            'jour_semaine' => 5,
            'heure' => '09:00',
            'type' => 'messe',
        ]);

        $this->get(route('paroisses.proches', ['lat' => 6.36, 'lng' => 2.43]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Public/Carte')
                ->where('paroisses.0.nom', 'Saint-Pierre')
                ->where('paroisses.0.prochaines_messes.0.heure', '09:00')
                ->where('centre.lat', 6.36)
                ->has('annuaire', 2)
                ->has('villes', 2)
            );

        $this->assertGreaterThan(0, $this->get(route('paroisses.proches', ['lat' => 6.36, 'lng' => 2.43]))
            ->viewData('page')['props']['paroisses'][1]['distance_km']);
        $this->assertSame([], $this->get(route('paroisses.proches', ['lat' => 6.36, 'lng' => 2.43]))
            ->viewData('page')['props']['paroisses'][1]['prochaines_messes']);
    }

    public function test_map_falls_back_to_city_filter_and_directory_without_geolocation(): void
    {
        $paroisse = Paroisse::factory()->create([
            'nom' => 'Saint-Marc',
            'ville' => 'Porto-Novo',
            'latitude' => 6.4969,
            'longitude' => 2.6037,
        ]);
        Paroisse::factory()->create(['nom' => 'Saint-Luc', 'ville' => 'Cotonou', 'latitude' => 6.36, 'longitude' => 2.43]);

        $this->get(route('paroisses.proches'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Public/Carte')
                ->where('centre', null)
                ->has('paroisses', 2)
            );

        $this->get(route('paroisses.proches', ['ville' => 'Porto-Novo']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Public/Carte')
                ->where('ville', 'Porto-Novo')
                ->has('paroisses', 1)
                ->where('paroisses.0.nom', 'Saint-Marc')
                ->where('paroisses.0.distance_km', null)
                ->has('annuaire', 2)
            );
    }

    public function test_public_parish_page_exposes_public_coordinates(): void
    {
        $paroisse = Paroisse::factory()->create([
            'ville' => 'Abomey-Calavi',
            'latitude' => 6.4422,
            'longitude' => 2.3461,
        ]);

        $props = $this->get(route('paroisse.show', $paroisse))->viewData('page')['props'];

        $this->assertSame('Abomey-Calavi', $props['paroisse']['ville']);
        $this->assertSame(6.4422, $props['paroisse']['latitude']);
        $this->assertSame(2.3461, $props['paroisse']['longitude']);
    }
}
