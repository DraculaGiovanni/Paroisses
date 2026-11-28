<?php

namespace Tests\Feature;

use App\Models\JournalAuditSupport;
use App\Models\User;
use App\Services\DeuxFacteursSupport;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DeuxFacteursSupportTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'JBSWY3DPEHPK3PXP';

    private function codeValide(string $secret = self::SECRET, int $decalage = 0): string
    {
        return Totp::code($secret, Totp::pasPour(time()) + $decalage);
    }

    public function test_rfc6238_reference_vector(): void
    {
        // Secret ASCII « 12345678901234567890 » : à t = 59 s, SHA-1, le code à 8 chiffres est 94287082 (donc 287082 sur 6).
        $secret = Totp::encoderBase32('12345678901234567890');

        $this->assertSame('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', $secret);
        $this->assertSame('287082', Totp::code($secret, Totp::pasPour(59)));
        $this->assertSame('081804', Totp::code($secret, Totp::pasPour(1111111109)));
        $this->assertSame('12345678901234567890', Totp::decoderBase32($secret));
    }

    public function test_tolerates_one_step_of_clock_drift_but_not_two(): void
    {
        $maintenant = 1_700_000_000;
        $pas = Totp::pasPour($maintenant);

        $this->assertSame($pas, Totp::verifier(self::SECRET, Totp::code(self::SECRET, $pas), null, $maintenant));
        $this->assertSame($pas - 1, Totp::verifier(self::SECRET, Totp::code(self::SECRET, $pas - 1), null, $maintenant));
        $this->assertSame($pas + 1, Totp::verifier(self::SECRET, Totp::code(self::SECRET, $pas + 1), null, $maintenant));
        $this->assertNull(Totp::verifier(self::SECRET, Totp::code(self::SECRET, $pas - 2), null, $maintenant));
        $this->assertNull(Totp::verifier(self::SECRET, 'abcdef', null, $maintenant));
        $this->assertNull(Totp::verifier(self::SECRET, '12345', null, $maintenant));
    }

    public function test_a_replayed_code_is_refused(): void
    {
        $maintenant = 1_700_000_000;
        $pas = Totp::pasPour($maintenant);
        $code = Totp::code(self::SECRET, $pas);

        $this->assertSame($pas, Totp::verifier(self::SECRET, $code, null, $maintenant));
        $this->assertNull(Totp::verifier(self::SECRET, $code, $pas, $maintenant));
    }

    public function test_the_space_is_blocked_until_the_second_factor_is_activated_then_verified(): void
    {
        $nouveau = User::factory()->support()->create();
        $this->actingAs($nouveau)->get(route('support.accueil'))->assertRedirect(route('support.2fa.activer'));
        $this->actingAs($nouveau)->get(route('support.audit.index'))->assertRedirect(route('support.2fa.activer'));

        $equipe = User::factory()->avecDeuxFacteurs()->create();
        $this->actingAs($equipe)->get(route('support.accueil'))->assertRedirect(route('support.2fa.verifier'));
        $this->actingAsSupport($equipe)->get(route('support.accueil'))->assertOk();
    }

    public function test_activation_confirms_with_a_valid_code_and_shows_backup_codes_once(): void
    {
        $support = User::factory()->support()->create();

        $this->actingAs($support)->get(route('support.2fa.activer'))->assertOk();
        $secret = session('support_totp_provisoire');
        $this->assertNotEmpty($secret);

        $this->actingAs($support)->get(route('support.2fa.qr'))->assertOk()->assertHeader('Content-Type', 'image/svg+xml');

        $this->post(route('support.2fa.confirmer'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertNull($support->fresh()->totp_confirme_le);

        $this->post(route('support.2fa.confirmer'), ['code' => $this->codeValide($secret)])
            ->assertRedirect(route('support.2fa.codes'));

        $support->refresh();
        $this->assertNotNull($support->totp_confirme_le);
        $this->assertSame($secret, $support->totp_secret);
        $this->assertCount(8, $support->codes_secours);
        $this->assertTrue(Hash::check(session('codes_secours')[0], $support->codes_secours[0]));

        $this->get(route('support.2fa.codes'))->assertOk();
        $this->get(route('support.2fa.codes'))->assertRedirect(route('support.accueil'));
        $this->get(route('support.accueil'))->assertOk();
        $this->assertTrue(JournalAuditSupport::where('action', '2fa.active')->exists());
    }

    public function test_verification_accepts_a_good_code_and_refuses_a_replay(): void
    {
        $support = User::factory()->avecDeuxFacteurs()->create();

        $this->actingAs($support)->post(route('support.2fa.valider'), ['code' => '111111'])->assertSessionHasErrors('code');

        $code = $this->codeValide();
        $this->actingAs($support)->post(route('support.2fa.valider'), ['code' => $code])->assertRedirect(route('support.accueil'));
        $this->assertTrue(JournalAuditSupport::where('action', '2fa.verifie')->exists());

        // Le même code, sur une nouvelle session : refusé (rejeu).
        $this->flushSession();
        $this->actingAs($support->fresh())->post(route('support.2fa.valider'), ['code' => $code])->assertSessionHasErrors('code');
    }

    public function test_five_wrong_codes_lock_the_account_for_fifteen_minutes(): void
    {
        $support = User::factory()->avecDeuxFacteurs()->create();

        foreach (range(1, 5) as $essai) {
            $this->actingAs($support->fresh())->post(route('support.2fa.valider'), ['code' => '00000'.$essai])->assertSessionHasErrors('code');
        }

        $support->refresh();
        $this->assertTrue(app(DeuxFacteursSupport::class)->estVerrouille($support));
        $this->assertTrue(JournalAuditSupport::where('action', '2fa.verrouille')->exists());

        // Même avec le bon code, le compte reste fermé pendant le verrouillage.
        $this->actingAs($support)->post(route('support.2fa.valider'), ['code' => $this->codeValide()])->assertSessionHasErrors('code');
        $this->assertFalse(session()->has('2fa_valide_le'));

        Carbon::setTestNow(now()->addMinutes(16));
        $this->actingAs($support->fresh())->post(route('support.2fa.valider'), ['code' => $this->codeValide()])->assertRedirect(route('support.accueil'));
        Carbon::setTestNow();
    }

    public function test_backup_codes_work_once(): void
    {
        $support = User::factory()->avecDeuxFacteurs()->create();
        $codes = app(DeuxFacteursSupport::class)->genererCodesSecours($support);

        $this->actingAs($support->fresh())->post(route('support.2fa.valider'), ['code' => $codes[0], 'secours' => true])
            ->assertRedirect(route('support.accueil'));
        $this->assertCount(7, $support->fresh()->codes_secours);

        $this->flushSession();
        $this->actingAs($support->fresh())->post(route('support.2fa.valider'), ['code' => $codes[0], 'secours' => true])
            ->assertSessionHasErrors('code');
        $this->actingAs($support->fresh())->post(route('support.2fa.valider'), ['code' => $codes[1], 'secours' => true])
            ->assertRedirect(route('support.accueil'));
    }

    public function test_inactivity_of_thirty_minutes_closes_the_session(): void
    {
        $support = User::factory()->avecDeuxFacteurs()->create();

        $this->actingAs($support)->withSession([
            '2fa_valide_le' => now()->timestamp,
            'support_derniere_activite' => now()->subMinutes(31)->timestamp,
        ])->get(route('support.accueil'))->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_sensitive_actions_require_a_recent_second_factor(): void
    {
        Route::middleware(['web', 'auth', 'support', '2fa', 'reauth:10'])->get('/support/test-sensible', fn () => 'ok')->name('support.test-sensible');
        Route::middleware(['web', 'auth', 'support', '2fa', 'reauth:10'])->post('/support/test-sensible', fn () => 'ok');

        $support = User::factory()->avecDeuxFacteurs()->create();

        $recente = [
            '2fa_valide_le' => now()->timestamp,
            'support_derniere_activite' => now()->timestamp,
        ];
        $ancienne = ['2fa_valide_le' => now()->subMinutes(11)->timestamp] + ['support_derniere_activite' => now()->timestamp];

        $this->actingAs($support)->withSession($recente)->get('/support/test-sensible')->assertOk();

        $this->actingAs($support)->withSession($ancienne)->get('/support/test-sensible')
            ->assertRedirect(route('support.2fa.verifier', ['retour' => '/support/test-sensible']));
        $this->actingAs($support)->withSession($ancienne)->post('/support/test-sensible')
            ->assertSessionHas('reauth_requise', true);
    }

    public function test_the_return_destination_cannot_leave_the_support_space(): void
    {
        $support = User::factory()->avecDeuxFacteurs()->create();

        $this->actingAs($support)->post(route('support.2fa.valider'), ['code' => $this->codeValide(), 'retour' => 'https://pirate.example/'])
            ->assertRedirect(route('support.accueil'));

        $this->flushSession();
        $support->forceFill(['totp_dernier_pas' => null])->save();
        $this->actingAs($support->fresh())->post(route('support.2fa.valider'), ['code' => $this->codeValide(), 'retour' => '//pirate.example'])
            ->assertRedirect(route('support.accueil'));
    }

    public function test_support_login_is_limited_to_three_attempts(): void
    {
        $support = User::factory()->support()->create(['password' => 'un-mot-de-passe-long']);

        foreach (range(1, 3) as $essai) {
            $this->post(route('login'), ['email' => $support->email, 'password' => 'faux'])->assertSessionHasErrors('email');
        }

        // Même le bon mot de passe est refusé tant que la limite n'est pas levée.
        $this->post(route('login'), ['email' => $support->email, 'password' => 'un-mot-de-passe-long'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_the_reset_command_prints_sql_and_changes_nothing(): void
    {
        $support = User::factory()->avecDeuxFacteurs()->create();

        $this->artisan('support:reset-2fa', ['email' => $support->email])
            ->expectsOutputToContain('UPDATE `users` SET `totp_secret` = NULL')
            ->assertSuccessful();

        $this->assertNotNull($support->fresh()->totp_confirme_le);
    }

    public function test_other_roles_cannot_use_the_second_factor_pages(): void
    {
        $this->actingAs(User::factory()->fidele()->create())->get(route('support.2fa.activer'))->assertNotFound();
        $this->actingAs(User::factory()->superAdmin()->create())->post(route('support.2fa.valider'), ['code' => '123456'])->assertNotFound();
    }
}
