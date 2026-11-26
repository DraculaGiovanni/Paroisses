<?php

namespace Tests\Feature;

use App\Models\Paroisse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProfileLayoutTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function team_members_open_their_profile_in_the_admin_space(): void
    {
        $paroisse = Paroisse::factory()->create();

        foreach (['admin', 'secretariat'] as $role) {
            $user = User::factory()->create(['role' => $role, 'paroisse_id' => $paroisse->id]);

            $this->actingAs($user)
                ->get(route('admin.profile.edit'))
                ->assertOk()
                ->assertInertia(fn (AssertableInertia $page) => $page->component('Profile/Edit'));
        }
    }

    #[Test]
    public function super_admin_has_a_dedicated_profile_route_in_the_super_space(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin', 'paroisse_id' => null]);

        $this->actingAs($superAdmin)
            ->get(route('super.profile.edit'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Profile/Edit')
                ->where('auth.user.role', 'super_admin'),
            );
    }

    #[Test]
    public function super_admin_is_redirected_from_the_admin_profile_space(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->get(route('admin.profile.edit'))
            ->assertRedirect(route('super.profile.edit'));
    }

    #[Test]
    public function team_member_cannot_open_the_super_profile_space(): void
    {
        $admin = User::factory()->admin()->create([
            'paroisse_id' => Paroisse::factory()->create()->id,
        ]);

        $this->actingAs($admin)
            ->get(route('super.profile.edit'))
            ->assertForbidden();
    }

    #[Test]
    public function lay_faithful_open_their_account_in_the_public_space(): void
    {
        $fidele = User::factory()->fidele()->create();

        $this->actingAs($fidele)
            ->get('/profile')
            ->assertRedirect(route('compte.edit'));

        $this->actingAs($fidele)
            ->get(route('admin.profile.edit'))
            ->assertRedirect(route('compte.edit'));
    }

    #[Test]
    public function the_legacy_profile_url_redirects_to_the_role_space(): void
    {
        $admin = User::factory()->admin()->create([
            'paroisse_id' => Paroisse::factory()->create()->id,
        ]);

        $this->actingAs($admin)
            ->get('/profile')
            ->assertRedirect(route('admin.profile.edit'));

        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->get('/profile')
            ->assertRedirect(route('super.profile.edit'));
    }
}
