<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Support\PublicFormToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_registration_screen_is_available_for_lay_faithful(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Auth/Register')
                ->has('form_token')
            );
    }

    public function test_a_lay_faithful_can_register_without_a_parish(): void
    {
        $response = $this->post(route('register'), $this->validPayload([
            'name' => 'Marie Koudjo',
            'email' => 'marie@example.com',
            'telephone' => '+229 01 23 45 67 89',
        ]));

        $response->assertRedirect(route('welcome', absolute: false));

        $user = User::where('email', 'marie@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('fidele', $user->role);
        $this->assertNull($user->paroisse_id);
        $this->assertSame('+229 01 23 45 67 89', $user->telephone);
        $this->assertTrue($user->actif);
        $this->assertFalse($user->must_change_password);
        $this->assertSame([], $user->effectivePermissions());
        $this->assertTrue(Hash::check('MotDePasseLong123', $user->password));
    }

    public function test_registration_rejects_duplicate_email_and_short_password(): void
    {
        User::factory()->create(['email' => 'deja@example.com']);

        $this->post(route('register'), $this->validPayload([
            'email' => 'deja@example.com',
        ]))->assertSessionHasErrors('email');

        $this->post(route('register'), $this->validPayload([
            'email' => 'autre@example.com',
            'password' => 'court',
            'password_confirmation' => 'court',
        ]))->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'autre@example.com']);
    }

    public function test_registration_rejects_filled_honeypot_and_invalid_token(): void
    {
        $this->post(route('register'), $this->validPayload([
            'email' => 'spam@example.com',
            'reference_colis' => 'spam',
        ]))->assertSessionHasErrors('reference_colis');

        $this->post(route('register'), $this->validPayload([
            'email' => 'expire@example.com',
            'form_token' => PublicFormToken::issue(Carbon::now()->subSeconds(PublicFormToken::MAX_AGE_SECONDS + 1)),
        ]))->assertSessionHasErrors('form_token');

        $this->post(route('register'), $this->validPayload([
            'email' => 'falsifie@example.com',
            'form_token' => 'faux.jetonsign',
        ]))->assertSessionHasErrors('form_token');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_is_rate_limited_to_five_attempts_per_hour(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('register'), $this->validPayload([
                'email' => 'fidele'.$attempt.'@example.com',
            ]))->assertRedirect(route('welcome', absolute: false));

            $this->assertTrue(auth()->check());
            auth()->logout();
        }

        $this->assertDatabaseCount('users', 5);

        $this->post(route('register'), $this->validPayload([
            'email' => 'sixieme@example.com',
        ]))->assertSessionHasErrors([
            'rate_limit' => 'Trop de tentatives d’inscription. Veuillez réessayer dans une heure.',
        ]);

        $this->assertDatabaseCount('users', 5);
    }

    public function test_a_lay_faithful_cannot_enter_the_administration(): void
    {
        $fidele = User::factory()->fidele()->create();

        $this->actingAs($fidele)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Jean Adjovi',
            'email' => 'jean@example.com',
            'telephone' => null,
            'password' => 'MotDePasseLong123',
            'password_confirmation' => 'MotDePasseLong123',
            'reference_colis' => '',
            'form_token' => PublicFormToken::issue(Carbon::now()->subSeconds(5)),
        ], $overrides);
    }
}
