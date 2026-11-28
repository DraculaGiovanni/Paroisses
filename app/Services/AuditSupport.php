<?php

namespace App\Services;

use App\Models\JournalAuditSupport;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Écrit le journal d'audit du support : qui, quoi, quand, avant et après.
 * Les valeurs sensibles sont masquées AVANT stockage, et chaque ligne est chaînée à la précédente
 * par une empreinte : supprimer ou retoucher une ligne casse la chaîne et se voit.
 */
class AuditSupport
{
    public const MASQUE = '[masqué]';

    /** Une clé contenant l'un de ces mots est toujours remplacée. */
    private const CLES_SENSIBLES = ['password', 'secret', 'token', 'totp', 'codes_secours', 'remember', 'key', 'corps', 'iban', 'numero'];

    /**
     * @param  Model|array{type: string, id: int|string}|null  $cible
     * @param  array<string, mixed>  $avant
     * @param  array<string, mixed>  $apres
     */
    public function enregistrer(
        string $action,
        Model|array|null $cible = null,
        array $avant = [],
        array $apres = [],
        ?string $motif = null,
        ?User $acteur = null,
        ?string $nomActeur = null,
    ): JournalAuditSupport {
        $acteur ??= auth()->user();
        [$typeCible, $idCible] = $this->decrireCible($cible);

        return DB::transaction(function () use ($action, $typeCible, $idCible, $avant, $apres, $motif, $acteur, $nomActeur): JournalAuditSupport {
            $precedente = JournalAuditSupport::query()->orderByDesc('id')->lockForUpdate()->value('empreinte') ?? str_repeat('0', 64);

            $ligne = [
                'acteur_id' => $acteur?->id,
                'acteur_nom' => Str::limit($acteur?->name ?? $nomActeur ?? 'inconnu', 100, ''),
                'action' => Str::limit($action, 50, ''),
                'cible_type' => $typeCible,
                'cible_id' => $idCible,
                'avant' => $avant === [] ? null : $this->masquer($avant),
                'apres' => $apres === [] ? null : $this->masquer($apres),
                'motif' => $motif !== null ? Str::limit($motif, 255, '') : null,
                'ip' => request()?->ip(),
                'navigateur' => Str::limit((string) request()?->userAgent(), 160, ''),
                'via_test' => session()->has('support_origine_id'),
                'created_at' => now()->format('Y-m-d H:i:s'),
            ];

            $ligne['empreinte'] = $this->empreinte($precedente, $ligne);

            return JournalAuditSupport::query()->create($ligne);
        });
    }

    /**
     * Recalcule toute la chaîne. Renvoie l'identifiant de la première ligne incohérente, ou null si tout est intact.
     */
    public function verifierChaine(): ?int
    {
        $precedente = str_repeat('0', 64);
        $defaut = null;

        JournalAuditSupport::query()->orderBy('id')->chunkById(500, function ($lignes) use (&$precedente, &$defaut): bool {
            foreach ($lignes as $ligne) {
                $attendue = $this->empreinte($precedente, [
                    'acteur_id' => $ligne->acteur_id,
                    'acteur_nom' => $ligne->acteur_nom,
                    'action' => $ligne->action,
                    'cible_type' => $ligne->cible_type,
                    'cible_id' => $ligne->cible_id,
                    'avant' => $ligne->avant,
                    'apres' => $ligne->apres,
                    'motif' => $ligne->motif,
                    'ip' => $ligne->ip,
                    'navigateur' => $ligne->navigateur,
                    'via_test' => (bool) $ligne->via_test,
                    'created_at' => $ligne->created_at->format('Y-m-d H:i:s'),
                ]);

                if (! hash_equals($attendue, (string) $ligne->empreinte)) {
                    $defaut = $ligne->id;

                    return false;
                }

                $precedente = $ligne->empreinte;
            }

            return true;
        });

        return $defaut;
    }

    /**
     * @param  array<string, mixed>  $donnees
     * @return array<string, mixed>
     */
    public function masquer(array $donnees): array
    {
        $resultat = [];

        foreach ($donnees as $cle => $valeur) {
            if (is_string($cle) && $this->estSensible($cle)) {
                $resultat[$cle] = self::MASQUE;
            } elseif (is_array($valeur)) {
                $resultat[$cle] = $this->masquer($valeur);
            } else {
                $resultat[$cle] = $valeur;
            }
        }

        return $resultat;
    }

    private function estSensible(string $cle): bool
    {
        $cle = Str::lower($cle);

        foreach (self::CLES_SENSIBLES as $mot) {
            if (str_contains($cle, $mot)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $ligne
     */
    private function empreinte(string $precedente, array $ligne): string
    {
        return hash('sha256', $precedente.json_encode($this->canonique($ligne), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * L'ordre des clés d'un champ JSON peut changer après un aller-retour en base : on le fixe avant de hacher.
     */
    private function canonique(mixed $valeur): mixed
    {
        if (! is_array($valeur)) {
            return $valeur;
        }

        $valeur = array_map(fn ($element) => $this->canonique($element), $valeur);

        if (! array_is_list($valeur)) {
            ksort($valeur);
        }

        return $valeur;
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function decrireCible(Model|array|null $cible): array
    {
        if ($cible instanceof Model) {
            return [class_basename($cible), (string) $cible->getKey()];
        }

        if (is_array($cible)) {
            return [isset($cible['type']) ? (string) $cible['type'] : null, isset($cible['id']) ? (string) $cible['id'] : null];
        }

        return [null, null];
    }
}
