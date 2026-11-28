<?php

namespace Tests\Feature;

use App\Models\JournalAuditSupport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperSupportCompteTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function donnees(array $surcharge = []): array
    {
        return $surcharge + [
            'name' => 'Agent Support',
            'email' => 'agent@example.com',
            'password' => 'motdepasse-provisoire',
        ];
    }

    public function test_super_admin_creates_a_support_account_and_it_is_audited(): void
    {
        $super = User::factory()->superAdmin()->create(['password' => Hash::make('password')]);

        $this->actingAs($super)->post(route('super.supports.store'), $this->donnees())->assertSessionHasNoErrors();

        $support = User::where('email', 'agent@example.com')->firstOrFail();
        $this->assertSame('support', $support->role);
        $this->assertNull($support->paroisse_id);
        $this->assertTrue($support->must_change_password);
        $this->assertTrue(Hash::check('motdepasse-provisoire', $support->password));
        $this->assertDatabaseHas('journal_audit_support', ['action' => 'support.cree', 'acteur_id' => $super->id]);
        $this->assertSame(1, JournalAuditSupport::count());
    }

    public function test_parish_admin_cannot_create_a_support_account(): void
    {
        $admin = User::factory()->admin()->create(['password' => Hash::make('password')]);

        $this->actingAs($admin)->post(route('super.supports.store'), $this->donnees())->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'agent@example.com']);
    }

    public function test_short_provisional_password_is_refused(): void
    {
        $super = User::factory()->superAdmin()->create(['password' => Hash::make('password')]);

        $this->actingAs($super)
            ->post(route('super.supports.store'), $this->donnees(['password' => 'court']))
            ->assertSessionHasErrors('password');
    }

    public function test_super_admin_can_deactivate_and_reactivate_a_support(): void
    {
        $super = User::factory()->superAdmin()->create(['password' => Hash::make('password')]);
        $support = User::factory()->support()->create();

        $this->actingAs($super)->patch(route('super.supports.basculer', $support));
        $this->assertFalse($support->fresh()->actif);

        $this->actingAs($super)->patch(route('super.supports.basculer', $support));
        $this->assertTrue($support->fresh()->actif);
        $this->assertDatabaseHas('journal_audit_support', ['action' => 'support.desactive']);
    }

    public function test_toggle_refuses_non_support_accounts(): void
    {
        $super = User::factory()->superAdmin()->create(['password' => Hash::make('password')]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($super)
            ->patch(route('super.supports.basculer', $admin))
            ->assertNotFound();
    }
}
