<?php

namespace Tests\Feature;

use App\Models\CauseDon;
use App\Models\Don;
use App\Models\MoyenPaiement;
use App\Models\Paroisse;
use App\Models\User;
use App\Support\PreuvePaiement;
use App\Support\PublicFormToken;
use App\Support\SmsMobileMoney;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SmsMobileMoneyTest extends TestCase
{
    use RefreshDatabase;

    private const TRANSFERT = 'Transfert 5000F a PAROISSE SAINT PIERRE(2290160000001) 2026-11-29 10:15:00 Frais: 50F Solde:20000F Ref: 12 ID: 12345678901';

    private const PAIEMENT = 'Vous avez effectue avec succes un paiement de 2000 FCFA a PAROISSE SAINT PIERRE. Frais: 0 FCFA. Solde courant: 8000 FCFA Reference: Offrande. ID de la transaction: 9876543210. Id de transaction externe : 11112222333344445..';

    private const RETRAIT = 'Vous JEAN TEST (2290160000009) avez retire via l\'agent: BOUTIQUE TEST (2290160000008), une somme 900 FCFA de votre compte mobile money 60000009 le 2026-11-29 09:00:00. solde disponible: 1100 FCFA. Frais: 100 FCFA. ID de la transaction: 5555666677..';

    private Paroisse $paroisse;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-30 10:00:00', 'Africa/Porto-Novo'));
        $this->paroisse = Paroisse::factory()->create();
        MoyenPaiement::factory()->create(['paroisse_id' => $this->paroisse->id, 'numero' => '01 60 00 00 01', 'titulaire' => 'Paroisse Saint-Pierre']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_three_mtn_formats_are_read(): void
    {
        $transfert = SmsMobileMoney::analyser(self::TRANSFERT);
        $this->assertSame(['transfert', 5000, '2290160000001', '12345678901'], [$transfert['type'], $transfert['montant'], $transfert['numero'], $transfert['id']]);
        $this->assertSame('2026-11-29 10:15', $transfert['date']->format('Y-m-d H:i'));

        $paiement = SmsMobileMoney::analyser(self::PAIEMENT);
        $this->assertSame(['paiement', 2000, 'PAROISSE SAINT PIERRE', '9876543210'], [$paiement['type'], $paiement['montant'], $paiement['destinataire'], $paiement['id']]);
        $this->assertNull($paiement['date']);

        $retrait = SmsMobileMoney::analyser(self::RETRAIT);
        $this->assertSame(['retrait', 900, '5555666677'], [$retrait['type'], $retrait['montant'], $retrait['id']]);
    }

    public function test_a_transfer_to_the_parish_with_the_right_amount_is_concordant(): void
    {
        $verification = SmsMobileMoney::verifier(self::TRANSFERT, 5000, MoyenPaiement::forParoisse($this->paroisse->id)->get(), '12345678901', now());

        $this->assertSame('concordant', $verification['statut']);
    }

    public function test_any_mismatch_asks_for_a_manual_check(): void
    {
        $moyens = MoyenPaiement::forParoisse($this->paroisse->id)->get();
        $etat = fn (array $verification, string $libelle): string => collect($verification['points'])->firstWhere('libelle', $libelle)['etat'];

        $mauvaisMontant = SmsMobileMoney::verifier(self::TRANSFERT, 10000, $moyens, null, now());
        $this->assertSame('a_verifier', $mauvaisMontant['statut']);
        $this->assertSame('ko', $etat($mauvaisMontant, 'Montant'));

        $autreNumero = SmsMobileMoney::verifier(str_replace('2290160000001', '2290169999999', self::TRANSFERT), 5000, $moyens, null, now());
        $this->assertSame('ko', $etat($autreNumero, 'Destinataire'));

        $ancien = SmsMobileMoney::verifier(self::TRANSFERT, 5000, $moyens, null, now()->addDays(10));
        $this->assertSame('ko', $etat($ancien, 'Date'));

        $autreReference = SmsMobileMoney::verifier(self::TRANSFERT, 5000, $moyens, 'MP999999', now());
        $this->assertSame('ko', $etat($autreReference, 'N° de transaction'));

        $retrait = SmsMobileMoney::verifier(self::RETRAIT, 900, $moyens, null, now());
        $this->assertSame('ko', $etat($retrait, 'Opération'));

        $paiementSansDate = SmsMobileMoney::verifier(self::PAIEMENT, 2000, $moyens, null, now());
        $this->assertSame('ok', $etat($paiementSansDate, 'Destinataire'));
        $this->assertSame('a_verifier', $paiementSansDate['statut']);
    }

    public function test_a_pasted_sms_fills_the_reference_and_the_admin_sees_the_verdict(): void
    {
        Storage::fake(PreuvePaiement::DISQUE);
        $cause = CauseDon::factory()->create(['paroisse_id' => $this->paroisse->id]);
        $jeton = PublicFormToken::issue(now());
        Carbon::setTestNow(now()->addSeconds(4));

        $this->post(route('paroisse.dons.store', $this->paroisse), [
            'cause_don_id' => $cause->id,
            'montant' => 5000,
            'anonyme' => true,
            'moyen_paiement' => 'mtn_momo',
            'reference_paiement' => '',
            'sms_paiement' => self::TRANSFERT,
            'preuve' => UploadedFile::fake()->image('capture.png', 120, 340),
            'form_token' => $jeton,
        ])->assertSessionHasNoErrors();

        $don = Don::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('12345678901', $don->reference_paiement);
        $this->assertSame(self::TRANSFERT, $don->sms_paiement);
        $this->assertStringNotContainsString('12345678901', (string) DB::table('dons')->value('sms_paiement'));

        $cure = User::factory()->admin()->create(['paroisse_id' => $this->paroisse->id]);
        $this->actingAs($cure)->get(route('admin.dons.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dons.data.0.verification_sms.statut', 'concordant')
            ->where('dons.data.0.sms', self::TRANSFERT));
    }
}
