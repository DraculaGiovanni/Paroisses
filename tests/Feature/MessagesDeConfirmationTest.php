<?php

namespace Tests\Feature;

use App\Models\Paroisse;
use App\Models\User;
use App\Services\MessagerieService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Chaque action de l'utilisateur doit se terminer par un message (toast) visible.
 */
class MessagesDeConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_logout_confirm_with_a_message(): void
    {
        $user = User::factory()->create(['paroisse_id' => Paroisse::factory()->create()->id]);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHas('success', 'Connexion réussie. Bienvenue !');

        $this->post(route('logout'))
            ->assertRedirect('/')
            ->assertSessionHas('success', 'Vous êtes déconnecté. À bientôt !');
    }

    public function test_deleting_a_messaging_message_confirms_with_a_message(): void
    {
        $paroisse = Paroisse::factory()->create();
        $cure = User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);
        $fidele = User::factory()->create(['role' => 'fidele', 'paroisse_id' => null, 'paroisse_suivie_id' => $paroisse->id]);

        $message = app(MessagerieService::class)->envoyer($fidele, $paroisse->id, $fidele->id, 'fidele', 'Bonjour');

        $this->actingAs($fidele)->delete(route('compte.messages.supprimer', $message))
            ->assertSessionHas('success', 'Message supprimé.');
    }
}
