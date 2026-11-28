<?php

namespace Tests\Feature;

use App\Models\CauseDon;
use App\Models\Don;
use App\Models\IntentionMesse;
use App\Models\Paroisse;
use App\Models\Quete;
use App\Models\User;
use App\Services\FinancesParoisseService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class FinancesParoisseTest extends TestCase
{
    use RefreshDatabase;

    private function maintenant(): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-11-28 12:00:00', 'Africa/Porto-Novo');
    }

    public function test_seuls_les_montants_confirmes_de_la_paroisse_sont_comptes(): void
    {
        $paroisse = Paroisse::factory()->create();
        $autre = Paroisse::factory()->create();
        $cause = CauseDon::factory()->create(['paroisse_id' => $paroisse->id, 'objectif' => 100000]);

        Quete::factory()->create(['paroisse_id' => $paroisse->id, 'date' => '2026-11-15', 'type' => 'ordinaire', 'montant' => 20000]);
        Quete::factory()->create(['paroisse_id' => $paroisse->id, 'date' => '2026-11-16', 'type' => 'denier', 'montant' => 7000]);
        Quete::factory()->create(['paroisse_id' => $autre->id, 'date' => '2026-11-15', 'type' => 'ordinaire', 'montant' => 999999]);
        Don::factory()->create(['paroisse_id' => $paroisse->id, 'cause_don_id' => $cause->id, 'montant' => 25000, 'statut' => 'confirme']);
        Don::factory()->create(['paroisse_id' => $paroisse->id, 'cause_don_id' => $cause->id, 'montant' => 50000, 'statut' => 'en_attente']);
        Don::factory()->create(['paroisse_id' => $paroisse->id, 'cause_don_id' => $cause->id, 'montant' => 60000, 'statut' => 'refuse']);
        IntentionMesse::create([
            'paroisse_id' => $paroisse->id, 'code_suivi' => 'FIN000001', 'nom_demandeur' => 'X', 'type' => 'defunt',
            'intention' => 'Une intention', 'date_souhaitee' => '2026-11-27', 'statut' => 'recue',
            'montant' => 3000, 'paiement_statut' => 'valide',
        ]);
        IntentionMesse::create([
            'paroisse_id' => $paroisse->id, 'code_suivi' => 'FIN000002', 'nom_demandeur' => 'Y', 'type' => 'defunt',
            'intention' => 'Une intention', 'date_souhaitee' => '2026-11-27', 'statut' => 'recue',
            'montant' => 4000, 'paiement_statut' => 'preuve_envoyee',
        ]);

        $this->travelTo($this->maintenant());

        $finances = app(FinancesParoisseService::class)->pour($paroisse->id, 12, $this->maintenant());

        $this->assertSame(20000, $finances['totaux']['quetes']);
        $this->assertSame(7000, $finances['totaux']['denier']);
        $this->assertSame(25000, $finances['totaux']['dons']);
        $this->assertSame(3000, $finances['totaux']['intentions']);
        $this->assertSame(55000, $finances['total']);
        $this->assertSame(1, $finances['a_verifier']['dons']);
        $this->assertSame(1, $finances['a_verifier']['intentions']);
        $this->assertSame(25, $finances['objectifs'][0]['pourcentage']);
        $this->assertCount(12, $finances['mois']);
    }

    public function test_le_cure_voit_la_page_finances(): void
    {
        $paroisse = Paroisse::factory()->create();

        $this->actingAsAdmin($paroisse)
            ->get(route('admin.finances.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Finances/Index')
                ->has('finances.series.quetes')
                ->where('periode', 12));
    }

    public function test_le_secretariat_a_besoin_de_la_permission(): void
    {
        $paroisse = Paroisse::factory()->create();

        $this->actingAs(User::factory()->create(['paroisse_id' => $paroisse->id, 'role' => 'secretariat', 'permissions' => ['dons.gerer']]))
            ->get(route('admin.finances.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['paroisse_id' => $paroisse->id, 'role' => 'secretariat', 'permissions' => ['finances.voir']]))
            ->get(route('admin.finances.index'))
            ->assertOk();
    }

    public function test_super_admin_support_et_fidele_n_ont_pas_acces(): void
    {
        $paroisse = Paroisse::factory()->create();

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.finances.index'))->assertForbidden();
        $this->actingAs(User::factory()->fidele()->create(['paroisse_id' => $paroisse->id]))->get(route('admin.finances.index'))->assertForbidden();
        $this->actingAsSupport()->get(route('admin.finances.index'))->assertForbidden();
    }

    public function test_un_invite_est_redirige_vers_la_connexion(): void
    {
        $this->get(route('admin.finances.index'))->assertRedirect(route('login'));
    }
}
