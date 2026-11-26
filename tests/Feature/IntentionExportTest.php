<?php

namespace Tests\Feature;

use App\Models\IntentionMesse;
use App\Models\Paroisse;
use App\Models\User;
use App\Services\IntentionExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Response as ResponseFacade;
use Tests\TestCase;

class IntentionExportTest extends TestCase
{
    use RefreshDatabase;

    protected Paroisse $paroisse;

    protected Paroisse $autreParoisse;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-26 08:00:00', 'Africa/Porto-Novo'));

        $this->paroisse = Paroisse::factory()->create(['nom' => 'Saint-Marc']);
        $this->autreParoisse = Paroisse::factory()->create(['nom' => 'Saint-Luc']);
        $this->admin = User::factory()->admin()->create(['paroisse_id' => $this->paroisse->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_exports_only_their_parish_as_a_list_of_intentions(): void
    {
        $this->createIntention($this->paroisse, [
            'nom_demandeur' => 'Marie Premier',
            'intention' => 'Pour la guérison',
            'type' => 'sante',
            'date_souhaitee' => '2026-11-27',
            'statut' => 'programmee',
        ]);
        $this->createIntention($this->autreParoisse, [
            'nom_demandeur' => 'Paul Ailleurs',
            'intention' => 'Intention d’une autre paroisse',
        ]);

        $capturee = [];
        $this->mock(IntentionExportService::class)
            ->shouldReceive('pdf')
            ->once()
            ->with('Saint-Marc', \Mockery::on(function (array $intentions) use (&$capturee): bool {
                $capturee = $intentions;

                return true;
            }))
            ->andReturn(ResponseFacade::make('pdf'));

        $this->actingAs($this->admin)
            ->get(route('admin.intentions.export', ['format' => 'pdf']))
            ->assertOk();

        $this->assertCount(1, $capturee);
        $this->assertSame('Marie Premier', $capturee[0]['nom_demandeur']);
        $this->assertSame('Pour la guérison', $capturee[0]['intention']);
        $this->assertSame('2026-11-27', $capturee[0]['date']);
        $this->assertSame('Santé', $capturee[0]['type']);
        $this->assertSame('Programmée', $capturee[0]['statut']);
    }

    public function test_filters_apply_to_status_type_and_period(): void
    {
        $this->createIntention($this->paroisse, [
            'nom_demandeur' => 'Marie',
            'type' => 'sante',
            'statut' => 'programmee',
            'date_souhaitee' => '2026-11-27',
            'date_programmee' => '2026-11-28',
        ]);
        $this->createIntention($this->paroisse, [
            'nom_demandeur' => 'Paul',
            'type' => 'defunt',
            'statut' => 'recue',
            'date_souhaitee' => '2026-12-15',
        ]);

        $capturee = [];
        $this->mock(IntentionExportService::class)
            ->shouldReceive('docx')
            ->once()
            ->with('Saint-Marc', \Mockery::on(function (array $intentions) use (&$capturee): bool {
                $capturee = $intentions;

                return true;
            }))
            ->andReturn(ResponseFacade::make('docx'));

        $this->actingAs($this->admin)
            ->get(route('admin.intentions.export', [
                'format' => 'docx',
                'statut' => 'programmee',
                'type' => 'sante',
                'debut' => '2026-11-28',
                'fin' => '2026-11-30',
            ]))->assertOk();

        $this->assertCount(1, $capturee);
        $this->assertSame('Marie', $capturee[0]['nom_demandeur']);
        $this->assertSame('2026-11-28', $capturee[0]['date']);
    }

    public function test_export_permissions_and_invalid_filters_are_enforced(): void
    {
        $secretariat = User::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'permissions' => [],
        ]);

        $this->actingAs($secretariat)
            ->get(route('admin.intentions.export', ['format' => 'pdf']))
            ->assertForbidden();

        $this->actingAs(User::factory()->fidele()->create())
            ->get(route('admin.intentions.export', ['format' => 'pdf']))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('admin.intentions.export', ['format' => 'xls']))
            ->assertSessionHasErrors('format');

        $this->actingAs($this->admin)
            ->get(route('admin.intentions.export', [
                'format' => 'pdf',
                'debut' => '2026-12-10',
                'fin' => '2026-12-01',
            ]))->assertSessionHasErrors('fin');
    }

    public function test_service_generates_real_pdf_and_docx_files(): void
    {
        $service = app(IntentionExportService::class);
        $intentions = [[
            'nom_demandeur' => 'Marie Dupont',
            'intention' => 'Pour la guérison',
            'date' => '2026-11-27',
            'type' => 'Santé',
            'statut' => 'Programmée',
        ]];

        $pdf = $service->pdf('Saint-Marc', $intentions);
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringContainsString('intentions-saint-marc-2026-11-26.pdf', $pdf->headers->get('Content-Disposition'));

        $docx = $service->docx('Saint-Marc', $intentions);
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            $docx->headers->get('Content-Type')
        );
        $this->assertStringStartsWith('PK', $docx->getContent());
        $this->assertStringContainsString('intentions-saint-marc-2026-11-26.docx', $docx->headers->get('Content-Disposition'));
    }

    /** @param array<string, mixed> $attributs */
    private function createIntention(Paroisse $paroisse, array $attributs = []): IntentionMesse
    {
        return IntentionMesse::create(array_merge([
            'paroisse_id' => $paroisse->id,
            'code_suivi' => 'CODE'.fake()->unique()->numerify('######'),
            'nom_demandeur' => 'Demandeur',
            'telephone' => null,
            'type' => 'defunt',
            'intention' => 'Une intention',
            'date_souhaitee' => '2026-11-27',
            'statut' => 'recue',
        ], $attributs));
    }
}
