<?php

namespace Tests\Feature;

use App\Models\Paroisse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParoisseSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_settings_without_uploading_files_succeeds(): void
    {
        $paroisse = Paroisse::factory()->create(['nom' => 'Ancien nom']);

        $this->actingAsAdmin($paroisse)->put(route('admin.paroisse.update'), [
            'nom' => 'Nouveau nom',
            'couleur_principale' => '#1E40AF',
            'logo' => '',
            'banniere' => '',
        ])->assertRedirect();

        $this->assertSame('Nouveau nom', $paroisse->fresh()->nom);
    }

    public function test_an_empty_parish_name_returns_a_french_validation_message(): void
    {
        $paroisse = Paroisse::factory()->create();

        $this->actingAsAdmin($paroisse)->put(route('admin.paroisse.update'), ['nom' => ''])
            ->assertSessionHasErrors(['nom' => 'Le champ nom est obligatoire.']);
    }
}
