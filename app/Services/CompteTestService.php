<?php

namespace App\Services;

use App\Models\Annonce;
use App\Models\Horaire;
use App\Models\Paroisse;
use App\Models\User;
use App\Support\Permission;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Compte de test du support : un seul par membre du support (garanti par un index unique),
 * rattaché à une paroisse de démonstration, jamais compté dans les statistiques.
 */
class CompteTestService
{
    /** Rôles que le compte de test peut endosser. Jamais « support ». */
    public const ROLES = [
        'fidele' => 'Fidèle',
        'secretariat' => 'Secrétariat',
        'admin' => 'Curé (administrateur)',
        'super_admin' => 'Super administrateur',
    ];

    public const INACTIVITE_JOURS = 7;

    public function pour(User $support): ?User
    {
        return User::query()->where('compte_test_de', $support->id)->first();
    }

    /**
     * @return array{0: User, 1: string} Le compte et son mot de passe (affiché une seule fois).
     */
    public function creer(User $support): array
    {
        if ($this->pour($support) !== null) {
            throw ValidationException::withMessages(['compte' => 'Vous avez déjà un compte de test.']);
        }

        $motDePasse = Str::password(20, symbols: false);

        try {
            $compte = DB::transaction(function () use ($support, $motDePasse): User {
                $compte = new User;
                $compte->forceFill([
                    'name' => 'Compte de test',
                    'email' => "test+{$support->id}@support.invalid",
                    'password' => Hash::make($motDePasse),
                    'role' => 'fidele',
                    'actif' => true,
                    'must_change_password' => false,
                    'compte_test_de' => $support->id,
                    'email_verified_at' => now(),
                    'last_login_at' => now(),
                ])->save();

                $this->rattacher($compte, 'fidele');

                return $compte->refresh();
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['compte' => 'Vous avez déjà un compte de test.']);
        }

        return [$compte, $motDePasse];
    }

    public function changerRole(User $compte, string $role): void
    {
        if (! array_key_exists($role, self::ROLES)) {
            throw ValidationException::withMessages(['role' => 'Rôle non autorisé pour le compte de test.']);
        }

        $this->rattacher($compte, $role);
    }

    public function reinitialiserMotDePasse(User $compte): string
    {
        $motDePasse = Str::password(20, symbols: false);
        $compte->forceFill(['password' => Hash::make($motDePasse), 'remember_token' => null])->save();

        return $motDePasse;
    }

    public function supprimer(User $compte): void
    {
        $compte->delete();
    }

    public function estExpire(User $compte): bool
    {
        return $compte->last_login_at === null || $compte->last_login_at->lt(now()->subDays(self::INACTIVITE_JOURS));
    }

    public function reactiver(User $compte): void
    {
        $compte->forceFill(['last_login_at' => now()])->save();
    }

    public function paroisseDeTest(): Paroisse
    {
        $paroisse = Paroisse::query()->where('est_test', true)->first();

        if ($paroisse !== null) {
            return $paroisse;
        }

        return DB::transaction(function (): Paroisse {
            $paroisse = new Paroisse;
            $paroisse->forceFill([
                'nom' => 'Paroisse de démonstration',
                'slug' => Paroisse::uniqueSlug('Paroisse de démonstration'),
                'diocese' => 'Démonstration',
                'ville' => 'Cotonou',
                'est_test' => true,
            ])->save();

            Horaire::withoutEvents(fn () => Horaire::query()->create([
                'paroisse_id' => $paroisse->id,
                'jour_semaine' => 0,
                'type' => 'messe',
                'heure' => '09:00',
                'lieu' => 'Église principale',
                'actif' => true,
            ]));

            Annonce::withoutEvents(fn () => Annonce::query()->create([
                'paroisse_id' => $paroisse->id,
                'titre' => 'Annonce de démonstration',
                'contenu' => 'Cette paroisse sert aux essais du support. Rien ici n’est réel.',
                'actif' => true,
                'publie_le' => now(),
            ]));

            return $paroisse;
        });
    }

    private function rattacher(User $compte, string $role): void
    {
        $paroisseId = $role === 'super_admin' ? null : $this->paroisseDeTest()->id;

        $compte->forceFill([
            'role' => $role,
            'paroisse_id' => in_array($role, ['secretariat', 'admin'], true) ? $paroisseId : null,
            'paroisse_suivie_id' => $role === 'fidele' ? $paroisseId : null,
            'permissions' => $role === 'secretariat' ? Permission::values() : null,
        ])->save();
    }
}
