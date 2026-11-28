<?php

namespace Tests;

use App\Models\Paroisse;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function actingAsAdmin(Paroisse $paroisse): static
    {
        return $this->actingAs(User::factory()->admin()->create([
            'paroisse_id' => $paroisse->id,
        ]));
    }

    /**
     * Support déjà passé par la 2FA : session validée à l'instant (30 minutes d'inactivité tolérées).
     */
    protected function actingAsSupport(?User $support = null): static
    {
        $support ??= User::factory()->avecDeuxFacteurs()->create();

        return $this->actingAs($support)->withSession([
            '2fa_valide_le' => now()->timestamp,
            'support_derniere_activite' => now()->timestamp,
        ]);
    }

    protected function actingAsSecretariat(Paroisse $paroisse): static
    {
        return $this->actingAs(User::factory()->create([
            'paroisse_id' => $paroisse->id,
            'role' => 'secretariat',
        ]));
    }
}
