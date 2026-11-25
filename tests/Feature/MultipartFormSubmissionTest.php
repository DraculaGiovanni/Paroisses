<?php

namespace Tests\Feature;

use App\Jobs\SendAnnoncePushNotification;
use App\Models\Annonce;
use App\Models\Paroisse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MultipartFormSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_paroisse_settings_are_saved_when_submitted_as_multipart_with_method_spoofing(): void
    {
        $paroisse = Paroisse::factory()->create(['nom' => 'Ancien nom']);

        $this->actingAsAdmin($paroisse)->post(route('admin.paroisse.update'), [
            '_method' => 'PUT',
            'nom' => 'Nouveau nom',
            'couleur_principale' => '#1E40AF',
            'logo' => '',
            'banniere' => '',
        ])->assertRedirect();

        $this->assertSame('Nouveau nom', $paroisse->fresh()->nom);
    }

    public function test_banner_upload_via_method_spoofing_is_visible_on_the_public_page(): void
    {
        Storage::fake('public');
        $paroisse = Paroisse::factory()->create();

        $this->actingAsAdmin($paroisse)->post(route('admin.paroisse.update'), [
            '_method' => 'PUT',
            'nom' => $paroisse->nom,
            'banniere' => UploadedFile::fake()->image('banniere.jpg', 640, 320),
        ])->assertSessionHasNoErrors();

        $paroisse->refresh();
        $this->assertNotNull($paroisse->banniere_path);
        Storage::disk('public')->assertExists($paroisse->banniere_path);

        $props = $this->get(route('paroisse.show', $paroisse))->viewData('page')['props'];
        $this->assertStringContainsString(basename($paroisse->banniere_path), $props['paroisse']['banniere_url']);
    }

    public function test_announcement_update_is_saved_when_submitted_as_multipart_with_method_spoofing(): void
    {
        Queue::fake([SendAnnoncePushNotification::class]);
        $paroisse = Paroisse::factory()->create();
        $annonce = Annonce::factory()->for($paroisse)->create(['titre' => 'Ancien titre']);

        $this->actingAsAdmin($paroisse)->post(route('admin.annonces.update', $annonce->id), [
            '_method' => 'PUT',
            'titre' => 'Nouveau titre',
            'contenu' => 'Contenu mis à jour',
            'categorie' => 'evenements',
            'actif' => true,
        ])->assertRedirect();

        $this->assertSame('Nouveau titre', $annonce->fresh()->titre);
    }
}
