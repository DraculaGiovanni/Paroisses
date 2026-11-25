<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Paroisse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ParoisseLogoIsolationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function shared_props_contain_only_the_current_parish_logo_and_accent(): void
    {
        Storage::fake('public');

        $paroisseA = Paroisse::factory()->create([
            'nom' => 'Paroisse A',
            'couleur_principale' => '#1E40AF',
        ]);
        $paroisseB = Paroisse::factory()->create([
            'nom' => 'Paroisse B',
            'couleur_principale' => '#047857',
        ]);

        $logoA = 'paroisses/'.$paroisseA->id.'/logo.png';
        $logoB = 'paroisses/'.$paroisseB->id.'/logo.png';
        Storage::disk('public')->put($logoA, 'logo-a');
        Storage::disk('public')->put($logoB, 'logo-b');
        $paroisseA->update(['logo_path' => $logoA]);
        $paroisseB->update(['logo_path' => $logoB]);

        $admin = User::factory()->admin()->create(['paroisse_id' => $paroisseA->id]);

        $props = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->viewData('page')['props'];

        $this->assertSame(Storage::url($logoA), $props['paroisse']['logo_url']);
        $this->assertNotEquals(Storage::url($logoB), $props['paroisse']['logo_url']);
        $this->assertSame('#1E40AF', $props['paroisse']['couleur_principale']);
        $this->assertSame('30 64 175', $props['paroisse']['couleur_vars']['--accent']);
        $this->assertCount(18, $props['accent_colors']);
    }

    #[Test]
    public function super_admin_without_parish_receives_no_logo_or_accent(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin', 'paroisse_id' => null]);

        $props = $this->actingAs($superAdmin)
            ->get(route('super.paroisses.index'))
            ->viewData('page')['props'];

        $this->assertNull($props['paroisse']);
    }

    #[Test]
    public function admin_of_parish_a_cannot_read_or_modify_the_logo_of_parish_b(): void
    {
        Storage::fake('public');

        $paroisseA = Paroisse::factory()->create(['nom' => 'Paroisse A']);
        $paroisseB = Paroisse::factory()->create(['nom' => 'Paroisse B']);

        $logoA = 'paroisses/'.$paroisseA->id.'/logo.png';
        $logoB = 'paroisses/'.$paroisseB->id.'/logo.png';
        Storage::disk('public')->put($logoA, 'ancien-logo-a');
        Storage::disk('public')->put($logoB, 'logo-b');
        $paroisseA->update(['logo_path' => $logoA]);
        $paroisseB->update(['logo_path' => $logoB]);

        // Créée avant toute authentification : le trait exige une paroisse_id explicite.
        $annonceBId = Annonce::factory()->create(['paroisse_id' => $paroisseB->id])->id;

        $adminA = User::factory()->admin()->create(['paroisse_id' => $paroisseA->id]);

        // L'écran de réglages ne montre que le logo de sa propre paroisse.
        $props = $this->actingAs($adminA)
            ->get(route('admin.paroisse.edit'))
            ->viewData('page')['props'];
        $this->assertSame(Storage::url($logoA), $props['paroisse']['logo_url']);
        $this->assertNotEquals(Storage::url($logoB), $props['paroisse']['logo_url']);

        // Même avec une tentative d'injection de paroisse_id, seul le dossier
        // de la paroisse A est écrit ; l'ancien fichier est supprimé.
        $this->actingAs($adminA)
            ->post(route('admin.paroisse.update'), [
                '_method' => 'PUT',
                'nom' => $paroisseA->nom,
                'paroisse_id' => $paroisseB->id,
                'logo' => UploadedFile::fake()->image('logo.png', 120, 120),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('paroisses/'.$paroisseA->id.'/logo.png', $paroisseA->fresh()->logo_path);
        Storage::disk('public')->assertExists($logoA);
        // L'ancien contenu a été remplacé, pas conservé sous un autre nom.
        $this->assertNotSame('ancien-logo-a', Storage::disk('public')->get($logoA));
        Storage::disk('public')->assertExists($logoB);
        $this->assertSame($logoB, $paroisseB->fresh()->logo_path);

        // Une ressource rattachée à l'autre paroisse reste introuvable (404).
        $this->actingAs($adminA)
            ->delete(route('admin.annonces.destroy', $annonceBId))
            ->assertNotFound();
    }
}
