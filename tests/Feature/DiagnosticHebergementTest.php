<?php

namespace Tests\Feature;

use App\Models\JournalAuditSupport;
use App\Models\Paroisse;
use App\Models\User;
use App\Services\DiagnosticHebergement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class DiagnosticHebergementTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_report_covers_every_area_and_contains_no_environment_value(): void
    {
        Http::fake(['api.github.com/*' => Http::response('Keep it logically awesome.', 200)]);

        $sections = app(DiagnosticHebergement::class)->executer();
        $titres = array_column($sections, 'titre');
        $rapport = app(DiagnosticHebergement::class)->texte($sections);

        foreach (['PHP', 'Fichiers', 'OPcache', 'Réseau sortant', 'Base de données', 'Contrôle de syntaxe PHP', 'Heure'] as $attendu) {
            $this->assertContains($attendu, $titres);
        }

        $this->assertStringNotContainsString((string) config('app.key'), $rapport);
        $motDePasseBase = (string) config('database.connections.mysql.password');
        if ($motDePasseBase !== '') {
            $this->assertStringNotContainsString($motDePasseBase, $rapport);
        }
        $this->assertStringNotContainsString('DB_PASSWORD', $rapport);
        $this->assertStringContainsString('[OK] Erreur de syntaxe détectée', $rapport);
        $this->assertStringContainsString('[OK] HTTPS vers api.github.com', $rapport);
    }

    public function test_a_network_failure_is_reported_not_thrown(): void
    {
        Http::fake(fn () => throw new \RuntimeException('connexion refusée'));

        $rapport = app(DiagnosticHebergement::class)->texte(app(DiagnosticHebergement::class)->executer());

        $this->assertStringContainsString('[KO] HTTPS vers api.github.com', $rapport);
    }

    public function test_the_temporary_table_and_files_are_removed(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);

        app(DiagnosticHebergement::class)->executer();

        $this->assertFalse(Schema::hasTable('support_diagnostic_tmp'));
        $this->assertFileDoesNotExist(storage_path('app/support-diagnostic/essai.txt'));
        $this->assertFileDoesNotExist(storage_path('app/support-diagnostic/opcache-essai.php'));
    }

    public function test_support_opens_the_page_and_the_run_is_audited(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);

        $this->actingAsSupport()->get(route('support.diagnostic'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Support/Diagnostic')
                ->has('sections', 7)
                ->where('rapport', fn ($texte) => str_contains($texte, 'Diagnostic d\'hébergement')));

        $actions = JournalAuditSupport::pluck('action')->all();
        $this->assertContains('diagnostic.execute', $actions);
        $this->assertContains('support.acces', $actions);
    }

    public function test_other_roles_and_visitors_cannot_open_the_page(): void
    {
        $paroisse = Paroisse::factory()->create();

        $this->get(route('support.diagnostic'))->assertRedirect(route('login'));

        foreach ([
            User::factory()->superAdmin()->create(),
            User::factory()->admin()->create(['paroisse_id' => $paroisse->id]),
            User::factory()->fidele()->create(),
        ] as $utilisateur) {
            $this->actingAs($utilisateur)->get(route('support.diagnostic'))->assertNotFound();
        }
    }
}
