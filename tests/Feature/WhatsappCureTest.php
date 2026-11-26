<?php

namespace Tests\Feature;

use App\Models\Paroisse;
use App\Models\User;
use App\Support\CureContact;
use App\Support\WhatsAppUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class WhatsappCureTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_their_whatsapp_link_from_the_profile(): void
    {
        $paroisse = Paroisse::factory()->create();
        $admin = User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);

        $this->actingAs($admin)
            ->patch(route('profile.update'), [
                'name' => $admin->name,
                'email' => $admin->email,
                'whatsapp_cure_url' => 'https://wa.me/2290123456789',
            ])->assertRedirect();

        $this->assertSame('https://wa.me/2290123456789', $admin->fresh()->whatsapp_cure_url);
    }

    public function test_only_official_whatsapp_domains_are_accepted(): void
    {
        $paroisse = Paroisse::factory()->create();
        $admin = User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);

        $this->actingAs($admin)
            ->patch(route('profile.update'), [
                'name' => $admin->name,
                'email' => $admin->email,
                'whatsapp_cure_url' => 'https://exemple.com/contact',
            ])->assertSessionHasErrors('whatsapp_cure_url');

        $this->actingAs($admin)
            ->patch(route('profile.update'), [
                'name' => $admin->name,
                'email' => $admin->email,
                'whatsapp_cure_url' => 'https://chat.whatsapp.com/abcdef',
            ])->assertRedirect();

        $this->assertSame('https://chat.whatsapp.com/abcdef', $admin->fresh()->whatsapp_cure_url);
    }

    public function test_a_lay_faithful_cannot_set_a_cure_whatsapp_link(): void
    {
        $fidele = User::factory()->fidele()->create();

        $this->actingAs($fidele)
            ->patch(route('profile.update'), [
                'name' => $fidele->name,
                'email' => $fidele->email,
                'whatsapp_cure_url' => 'https://wa.me/2290123456789',
            ])->assertRedirect();

        $this->assertNull($fidele->fresh()->whatsapp_cure_url);
    }

    public function test_the_cure_link_is_exposed_on_public_and_booking_pages(): void
    {
        $paroisse = Paroisse::factory()->create([
            'whatsapp_channel_url' => 'https://chat.whatsapp.com/paroisse',
        ]);
        $admin = User::factory()->admin()->create([
            'paroisse_id' => $paroisse->id,
            'whatsapp_cure_url' => 'https://wa.me/2290123456789',
        ]);

        $this->assertSame('https://wa.me/2290123456789', CureContact::whatsappUrl($paroisse->id));

        $this->get(route('paroisse.show', $paroisse))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Public/Paroisse')
                ->where('cure_whatsapp_url', 'https://wa.me/2290123456789')
            );

        $this->actingAs(User::factory()->fidele()->create())
            ->get(route('paroisse.rendezvous.index', $paroisse))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Public/RendezVous/Index')
                ->where('cure_whatsapp_url', 'https://wa.me/2290123456789')
            );

        $this->actingAs(User::factory()->fidele()->create())
            ->get(route('paroisse.message-cure.create', $paroisse))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Public/MessageCure/Create')
                ->where('cure_whatsapp_url', 'https://wa.me/2290123456789')
            );
    }

    public function test_prefilled_whatsapp_links_prefer_the_cure_over_the_parish_channel(): void
    {
        $paroisse = Paroisse::factory()->create([
            'whatsapp_channel_url' => 'https://chat.whatsapp.com/paroisse',
        ]);
        User::factory()->admin()->create([
            'paroisse_id' => $paroisse->id,
            'whatsapp_cure_url' => 'https://wa.me/2290123456789',
        ]);

        $lien = WhatsAppUrl::pourParoisse($paroisse, 'Bonjour, une question.');

        $this->assertStringStartsWith('https://wa.me/2290123456789?text=', $lien);
        $this->assertStringContainsString(rawurlencode('Bonjour, une question.'), $lien);
    }

    public function test_parish_channel_is_used_when_the_cure_has_no_link(): void
    {
        $paroisse = Paroisse::factory()->create([
            'whatsapp_channel_url' => 'https://chat.whatsapp.com/paroisse',
        ]);
        User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);

        $this->assertNull(CureContact::whatsappUrl($paroisse->id));
        $this->assertStringStartsWith(
            'https://chat.whatsapp.com/paroisse?text=',
            WhatsAppUrl::pourParoisse($paroisse, 'Bonjour')
        );
    }
}
