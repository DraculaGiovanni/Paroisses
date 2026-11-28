<?php

namespace Tests\Feature;

use App\Models\Paroisse;
use App\Models\User;
use App\Support\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CollecteUtilisationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['statistiques.suivi_actif' => true]);

        Cache::flush();
        Carbon::setTestNow(Carbon::parse('2026-11-28 14:20:00', 'Africa/Porto-Novo'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_a_login_is_recorded_without_ip_or_user_agent(): void
    {
        $fidele = User::factory()->fidele()->create(['password' => 'un-mot-de-passe-long']);

        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Linux; Android 13) Mobile Safari'])
            ->post(route('login'), ['email' => $fidele->email, 'password' => 'un-mot-de-passe-long']);

        $this->assertDatabaseHas('connexions', ['user_id' => $fidele->id, 'role' => 'fidele', 'appareil' => 'mobile', 'connecte_le' => '2026-11-28 14:20:00']);
        $this->assertSame(['id', 'user_id', 'role', 'paroisse_id', 'appareil', 'connecte_le'], Schema::getColumnListing('connexions'));
    }

    public function test_ten_requests_in_the_same_hour_write_a_single_row(): void
    {
        $paroisse = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create(['paroisse_suivie_id' => $paroisse->id]);

        foreach (range(1, 10) as $i) {
            $this->actingAs($fidele)->get(route('compte.edit'));
        }

        $this->assertSame(1, DB::table('activite_horaire')->count());
        $this->assertDatabaseHas('activite_horaire', ['user_id' => $fidele->id, 'jour' => '2026-11-28', 'heure' => 14, 'role' => 'fidele', 'paroisse_id' => $paroisse->id]);

        Carbon::setTestNow(Carbon::parse('2026-11-28 15:05:00', 'Africa/Porto-Novo'));
        Cache::flush();
        $this->actingAs($fidele)->get(route('compte.edit'));
        $this->assertSame(2, DB::table('activite_horaire')->count());
    }

    public function test_a_feature_is_recorded_once_per_user_and_day(): void
    {
        $paroisse = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create(['paroisse_suivie_id' => $paroisse->id]);

        $this->actingAs($fidele)->get(route('compte.calendrier'));
        $this->actingAs($fidele)->get(route('compte.calendrier'));
        $this->actingAs($fidele)->get(route('paroisses.proches'));

        $this->assertSame(1, DB::table('usage_fonctionnalites')->where('fonctionnalite', 'calendrier')->count());
        $this->assertSame(1, DB::table('usage_fonctionnalites')->where('fonctionnalite', 'carte')->count());
    }

    public function test_financial_usage_is_flagged_and_never_exposed(): void
    {
        $paroisse = Paroisse::factory()->create();
        $cure = User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);

        $this->actingAs($cure)->get(route('admin.dons.index'));

        $this->assertDatabaseHas('usage_fonctionnalites', ['fonctionnalite' => 'dons', 'user_id' => $cure->id]);
        $this->assertTrue(config('statistiques.fonctionnalites.dons.financier'));
        $this->assertTrue(config('statistiques.fonctionnalites.quetes.financier'));
        $this->assertTrue(config('statistiques.fonctionnalites.paiements.financier'));
        $this->assertFalse(config('statistiques.fonctionnalites.horaires.financier') ?? false);
    }

    public function test_support_test_accounts_and_test_parishes_are_never_counted(): void
    {
        $support = User::factory()->avecDeuxFacteurs()->create();
        $this->actingAsSupport($support)->get(route('support.accueil'))->assertOk();

        $proprietaire = User::factory()->support()->create();
        $test = User::factory()->fidele()->create(['compte_test_de' => $proprietaire->id]);
        $this->actingAs($test)->get(route('compte.edit'));

        $paroisseTest = Paroisse::factory()->create(['est_test' => true]);
        $membre = User::factory()->create(['paroisse_id' => $paroisseTest->id]);
        $this->actingAs($membre)->get(route('admin.dashboard'));

        $this->assertSame(0, DB::table('activite_horaire')->count());
        $this->assertSame(0, DB::table('usage_fonctionnalites')->count());
        $this->assertSame(0, DB::table('connexions')->count());
    }

    public function test_visitors_failed_requests_and_polling_are_ignored(): void
    {
        $fidele = User::factory()->fidele()->create();

        $this->get(route('welcome'));
        $this->actingAs($fidele)->get('/page-inexistante');
        $this->actingAs($fidele)->get(route('compte.edit'), ['X-Inertia-Partial-Component' => 'Fidele/Compte', 'X-Inertia' => 'true']);

        $this->assertSame(0, DB::table('activite_horaire')->count());
    }

    public function test_purge_removes_only_rows_older_than_the_retention_period(): void
    {
        $fidele = User::factory()->fidele()->create();
        $ancien = now('Africa/Porto-Novo')->subDays(401);
        $recent = now('Africa/Porto-Novo')->subDays(10);

        foreach ([$ancien, $recent] as $date) {
            DB::table('connexions')->insert(['user_id' => $fidele->id, 'role' => 'fidele', 'appareil' => 'mobile', 'connecte_le' => $date->format('Y-m-d H:i:s')]);
            DB::table('activite_horaire')->insert(['user_id' => $fidele->id, 'jour' => $date->toDateString(), 'heure' => 9, 'role' => 'fidele']);
            DB::table('usage_fonctionnalites')->insert(['jour' => $date->toDateString(), 'fonctionnalite' => 'agenda', 'user_id' => $fidele->id]);
        }

        $this->artisan('statistiques:purger')->expectsOutputToContain('3 ligne(s) supprimée(s)')->assertSuccessful();

        $this->assertSame(1, DB::table('connexions')->count());
        $this->assertSame(1, DB::table('activite_horaire')->count());
        $this->assertSame(1, DB::table('usage_fonctionnalites')->count());
    }

    public function test_the_cron_route_purges_at_most_once_a_day(): void
    {
        config(['reminders.cron_token' => 'jeton-secret']);
        $fidele = User::factory()->fidele()->create();
        $ancien = now('Africa/Porto-Novo')->subDays(500);

        DB::table('connexions')->insert(['user_id' => $fidele->id, 'role' => 'fidele', 'appareil' => 'mobile', 'connecte_le' => $ancien->format('Y-m-d H:i:s')]);
        $this->withToken('jeton-secret')->get(route('rappels.cron'))->assertOk();
        $this->assertSame(0, DB::table('connexions')->count());

        DB::table('connexions')->insert(['user_id' => $fidele->id, 'role' => 'fidele', 'appareil' => 'mobile', 'connecte_le' => $ancien->format('Y-m-d H:i:s')]);
        $this->withToken('jeton-secret')->get(route('rappels.cron'))->assertOk();
        $this->assertSame(1, DB::table('connexions')->count());
    }

    public function test_finance_features_follow_the_permissions_but_usage_is_still_counted_for_authorized_users_only(): void
    {
        $paroisse = Paroisse::factory()->create();
        $sansDroit = User::factory()->create(['paroisse_id' => $paroisse->id, 'permissions' => [Permission::HorairesGerer->value]]);

        $this->actingAs($sansDroit)->get(route('admin.dons.index'))->assertForbidden();

        $this->assertDatabaseMissing('usage_fonctionnalites', ['fonctionnalite' => 'dons']);
    }
}
