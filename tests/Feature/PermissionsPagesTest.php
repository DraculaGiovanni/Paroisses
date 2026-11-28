<?php

namespace Tests\Feature;

use App\Models\Paroisse;
use App\Models\User;
use App\Support\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Les pages réservées au curé peuvent être confiées à un membre de l'équipe par une permission.
 */
class PermissionsPagesTest extends TestCase
{
    use RefreshDatabase;

    private function secretaire(array $permissions): User
    {
        return User::factory()->create([
            'paroisse_id' => Paroisse::factory()->create()->id,
            'role' => 'secretariat',
            'permissions' => $permissions,
        ]);
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function pagesConfiables(): array
    {
        return [
            'réglages de la paroisse' => ['admin.paroisse.edit', 'paroisse.parametrer'],
            'avis' => ['admin.avis.index', 'avis.moderer'],
            'journal d’activité' => ['admin.activites.index', 'journal.voir'],
        ];
    }

    #[DataProvider('pagesConfiables')]
    public function test_la_permission_ouvre_la_page_et_son_absence_la_ferme(string $route, string $permission): void
    {
        $this->actingAs($this->secretaire(['annonces.gerer']))->get(route($route))->assertForbidden();
        $this->actingAs($this->secretaire([$permission]))->get(route($route))->assertOk();
        $this->actingAs(User::factory()->admin()->create(['paroisse_id' => Paroisse::factory()->create()->id]))->get(route($route))->assertOk();
    }

    public function test_la_gestion_de_l_equipe_reste_reservee_au_cure(): void
    {
        $this->actingAs($this->secretaire(Permission::values()))->get(route('admin.equipe.index'))->assertForbidden();
    }

    public function test_les_nouvelles_permissions_sont_proposees_et_nommees(): void
    {
        foreach (['paroisse.parametrer', 'journal.voir', 'avis.moderer'] as $valeur) {
            $this->assertContains($valeur, Permission::values());
        }

        foreach (Permission::cases() as $permission) {
            $this->assertNotSame('', $permission->libelle());
        }
    }

    public function test_la_permission_manquante_est_retrouvee_d_apres_la_route(): void
    {
        $this->assertSame(Permission::DonsGerer, Permission::pourRoute('admin.dons.index'));
        $this->assertSame(Permission::IntentionsGerer, Permission::pourRoute('admin.paiements.index'));
        $this->assertSame(Permission::AvisModerer, Permission::pourRoute('admin.avis.index'));
        $this->assertSame(Permission::ParoisseParametrer, Permission::pourRoute('admin.paroisse.bannieres.store'));
        $this->assertNull(Permission::pourRoute('admin.equipe.index'));
        $this->assertNull(Permission::pourRoute(null));
    }
}
