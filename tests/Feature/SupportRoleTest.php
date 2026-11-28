<?php

namespace Tests\Feature;

use App\Models\Paroisse;
use App\Models\User;
use App\Support\AuthRedirect;
use App\Support\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SupportRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_support_has_no_parish_and_no_business_permission(): void
    {
        $support = User::factory()->support()->create();

        $this->assertTrue($support->isSupport());
        $this->assertNull($support->paroisse_id);
        $this->assertFalse($support->isAdmin());
        $this->assertFalse($support->isSuperAdmin());

        foreach (Permission::cases() as $permission) {
            $this->assertFalse($support->hasPermission($permission), $permission->value);
        }
        $this->assertSame([], $support->effectivePermissions());
    }

    public function test_only_support_reaches_the_support_area(): void
    {
        $paroisse = Paroisse::factory()->create();

        $this->actingAsSupport()->get(route('support.accueil'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Support/Accueil'));

        foreach ([
            User::factory()->superAdmin()->create(),
            User::factory()->admin()->create(['paroisse_id' => $paroisse->id]),
            User::factory()->create(['paroisse_id' => $paroisse->id]),
            User::factory()->fidele()->create(),
        ] as $autre) {
            $this->actingAs($autre)->get(route('support.accueil'))->assertNotFound();
        }

        auth()->logout();
        $this->get(route('support.accueil'))->assertRedirect(route('login'));
    }

    public function test_support_cannot_use_the_admin_or_super_admin_areas(): void
    {
        $support = User::factory()->avecDeuxFacteurs()->create();

        $this->actingAs($support)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($support)->get(route('super.paroisses.index'))->assertForbidden();
        $this->actingAs($support)->get(route('super.contenus.index'))->assertForbidden();
        $this->actingAs($support)->get(route('admin.dons.index'))->assertForbidden();
    }

    public function test_support_is_never_listed_nor_assignable_by_the_team_pages(): void
    {
        $paroisse = Paroisse::factory()->create();
        $cure = User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);
        $super = User::factory()->superAdmin()->create();
        $support = User::factory()->support()->create();

        foreach ([$cure, $super] as $viewer) {
            $this->actingAs($viewer)->get(route('admin.equipe.index'))
                ->assertInertia(fn (AssertableInertia $page) => $page
                    ->where('members', fn ($members) => collect($members)->doesntContain('id', $support->id)));
        }

        $this->actingAs($cure)->post(route('admin.equipe.store'), [
            'name' => 'Intrus', 'email' => 'intrus@example.com', 'role' => 'support',
        ])->assertSessionHasErrors('role');

        $secretaire = User::factory()->create(['paroisse_id' => $paroisse->id]);
        $this->actingAs($cure)->put(route('admin.equipe.update', $secretaire), ['role' => 'support'])
            ->assertSessionHasErrors('role');
        $this->assertSame('secretariat', $secretaire->fresh()->role);

        // Un admin ne peut ni modifier, ni bannir, ni supprimer un support.
        $this->actingAs($cure)->patch(route('admin.equipe.toggle-actif', $support))->assertNotFound();
        $this->actingAs($super)->delete(route('admin.equipe.destroy', $support))->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $support->id, 'actif' => true]);
    }

    public function test_support_lands_on_its_own_space_after_login(): void
    {
        $support = User::factory()->support()->create();

        $this->assertSame(route('support.accueil', absolute: false), AuthRedirect::destination($support));
    }

    public function test_secrets_of_the_second_factor_are_never_serialized(): void
    {
        $support = User::factory()->support()->create(['totp_secret' => 'JBSWY3DPEHPK3PXP', 'codes_secours' => ['hash']]);

        $json = json_encode($support->fresh()->toArray());

        $this->assertStringNotContainsString('JBSWY3DPEHPK3PXP', $json);
        $this->assertStringNotContainsString('totp_secret', $json);
        $this->assertStringNotContainsString('codes_secours', $json);
        // Chiffré en base : la valeur brute stockée n'est pas le secret en clair.
        $this->assertNotSame('JBSWY3DPEHPK3PXP', \DB::table('users')->where('id', $support->id)->value('totp_secret'));
    }

    public function test_the_creation_command_prints_sql_and_creates_nothing(): void
    {
        $this->artisan('support:creer', ['email' => 'support@example.com', 'nom' => 'Aide Technique'])
            ->expectsQuestion('Mot de passe provisoire (12 caractères minimum)', 'un-mot-de-passe-long')
            ->expectsOutputToContain("'support', NULL, 1, 1")
            ->assertSuccessful();

        $this->assertDatabaseMissing('users', ['email' => 'support@example.com']);

        $this->artisan('support:creer', ['email' => 'support@example.com', 'nom' => 'Court'])
            ->expectsQuestion('Mot de passe provisoire (12 caractères minimum)', 'court')
            ->assertFailed();
    }
}
