<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Paroisse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GestionEquipeSuperAdminTest extends TestCase
{
    use RefreshDatabase;

    private Paroisse $paroisse;

    private User $super;

    private User $cure;

    private User $secretaire;

    protected function setUp(): void
    {
        parent::setUp();

        $this->paroisse = Paroisse::factory()->create();
        $this->super = User::factory()->superAdmin()->create();
        $this->cure = User::factory()->admin()->create(['paroisse_id' => $this->paroisse->id]);
        $this->secretaire = User::factory()->create(['paroisse_id' => $this->paroisse->id]);
    }

    public function test_super_admin_can_delete_a_team_member_permanently(): void
    {
        $this->actingAs($this->super)
            ->delete(route('admin.equipe.destroy', $this->secretaire))
            ->assertRedirect(route('admin.equipe.index'));

        $this->assertDatabaseMissing('users', ['id' => $this->secretaire->id]);
    }

    public function test_parish_admin_and_secretary_cannot_delete_members(): void
    {
        $this->actingAs($this->cure)->delete(route('admin.equipe.destroy', $this->secretaire))->assertForbidden();
        $this->actingAs($this->secretaire)->delete(route('admin.equipe.destroy', $this->cure))->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $this->secretaire->id]);
        $this->assertDatabaseHas('users', ['id' => $this->cure->id]);
    }

    public function test_super_admin_cannot_delete_or_ban_themselves_or_another_super_admin(): void
    {
        $autreSuper = User::factory()->superAdmin()->create();

        $this->actingAs($this->super)->delete(route('admin.equipe.destroy', $this->super))->assertForbidden();
        $this->actingAs($this->super)->delete(route('admin.equipe.destroy', $autreSuper))->assertForbidden();
        $this->actingAs($this->super)->patch(route('admin.equipe.toggle-actif', $autreSuper))->assertForbidden();
        $this->actingAs($this->super)->post(route('admin.equipe.reset-password', $autreSuper))->assertForbidden();

        $this->assertTrue($autreSuper->fresh()->actif);
    }

    public function test_last_active_admin_of_a_parish_cannot_be_deleted(): void
    {
        $this->actingAs($this->super)
            ->delete(route('admin.equipe.destroy', $this->cure))
            ->assertSessionHasErrors('actif');

        $this->assertDatabaseHas('users', ['id' => $this->cure->id]);
    }

    public function test_super_admin_resets_password_with_a_one_time_temporary_password(): void
    {
        $ancien = $this->secretaire->password;

        $this->actingAs($this->super)
            ->post(route('admin.equipe.reset-password', $this->secretaire))
            ->assertRedirect(route('admin.equipe.index'))
            ->assertSessionHas('temporary_password');

        $this->secretaire->refresh();
        $this->assertNotSame($ancien, $this->secretaire->password);
        $this->assertTrue($this->secretaire->must_change_password);
    }

    public function test_super_admin_can_change_role_ban_and_reactivate(): void
    {
        $this->actingAs($this->super)
            ->put(route('admin.equipe.update', $this->secretaire), ['role' => 'admin'])
            ->assertRedirect();
        $this->assertSame('admin', $this->secretaire->fresh()->role);

        $this->actingAs($this->super)->patch(route('admin.equipe.toggle-actif', $this->secretaire))->assertRedirect();
        $this->assertFalse($this->secretaire->fresh()->actif);

        $this->actingAs($this->super)->patch(route('admin.equipe.toggle-actif', $this->secretaire))->assertRedirect();
        $this->assertTrue($this->secretaire->fresh()->actif);
    }

    public function test_banned_member_is_logged_out_and_cannot_sign_in(): void
    {
        $this->secretaire->update(['actif' => false]);

        $this->actingAs($this->secretaire)->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login'), ['email' => $this->secretaire->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
    }

    public function test_security_actions_are_recorded_in_the_journal_with_filters(): void
    {
        $this->actingAs($this->super);
        $this->post(route('admin.equipe.reset-password', $this->secretaire));
        $this->patch(route('admin.equipe.toggle-actif', $this->secretaire));
        $this->put(route('admin.equipe.update', $this->secretaire), ['role' => 'admin']);
        $this->delete(route('admin.equipe.destroy', $this->secretaire));

        $actions = Activite::pluck('action')->all();
        foreach (['utilisateur.mdp_reinitialise', 'utilisateur.banni', 'utilisateur.role_modifie', 'utilisateur.supprime'] as $attendue) {
            $this->assertContains($attendue, $actions);
        }

        $this->get(route('admin.activites.index', ['type' => 'User', 'periode' => 'aujourdhui', 'membre' => $this->super->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filtres.type', 'User')
                ->where('activites.data.0.gravite', 'securite'));

        $this->get(route('admin.activites.index', ['type' => 'Annonce']))
            ->assertInertia(fn ($page) => $page->has('activites.data', 0));
    }

    public function test_team_page_lists_the_parish_of_each_member_for_the_super_admin(): void
    {
        $this->actingAs($this->super)->get(route('admin.equipe.index'))
            ->assertInertia(fn ($page) => $page->where('members.0.paroisse_nom', $this->paroisse->nom));
    }
}
