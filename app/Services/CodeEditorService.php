<?php

namespace App\Services;

use App\Models\User;
use App\Models\VersionCode;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Écriture sécurisée des fichiers de niveau A : syntaxe vérifiée, conflit détecté, sauvegarde AVANT,
 * écriture atomique, audit, e-mail d'alerte. Aucune exécution du code édité : ni include, ni eval, ni php -l.
 */
class CodeEditorService
{
    public function __construct(
        private readonly CodeFileService $fichiers,
        private readonly AuditSupport $audit,
        private readonly GithubSyncService $github,
    ) {}

    /**
     * Vérifie la syntaxe sans rien écrire.
     *
     * @return array{valide: bool, ligne: ?int, message: ?string}
     */
    public function verifierSyntaxe(string $chemin, string $contenu): array
    {
        $relatif = $this->fichiers->normaliser($chemin);
        $this->verifierTaille($contenu);

        try {
            $this->controlerSyntaxe($relatif, $contenu);
        } catch (CodeException $exception) {
            return ['valide' => false, 'ligne' => $exception->details['ligne'] ?? null, 'message' => $exception->getMessage()];
        }

        return ['valide' => true, 'ligne' => null, 'message' => null];
    }

    /**
     * @return array{version: VersionCode, hash: string, verification: list<string>}
     */
    public function enregistrer(User $auteur, string $chemin, string $contenu, string $hashAvant, string $message, string $origine = 'edition'): array
    {
        $message = trim($message);

        if (mb_strlen($message) < 10) {
            throw new CodeException('Expliquez la modification en 10 caractères au moins.', 422, ['champ' => 'message']);
        }

        $relatif = $this->fichiers->normaliser($chemin);

        $niveau = $this->fichiers->niveau($relatif);

        if ($niveau === CodeFileService::NIVEAU_C) {
            throw new CodeException('Fichier introuvable.', 404);
        }

        if ($niveau !== CodeFileService::NIVEAU_A) {
            throw new CodeException('Ce fichier ne peut pas être modifié en ligne.', 403);
        }

        if (! $this->fichiers->extensionPermise($relatif)) {
            throw new CodeException('Fichier introuvable.', 404);
        }

        $this->verifierTaille($contenu);
        $this->controlerSyntaxe($relatif, $contenu);

        $absolu = $this->fichiers->resoudre($relatif);
        $actuel = (string) file_get_contents($absolu);
        $hashActuel = hash('sha256', $actuel);

        if (! hash_equals($hashActuel, $hashAvant)) {
            throw new CodeException('Le fichier a changé depuis votre lecture. Rechargez-le avant d’enregistrer.', 409);
        }

        if ($actuel === $contenu) {
            throw new CodeException('Aucune modification à enregistrer.', 422);
        }

        $version = DB::transaction(function () use ($auteur, $relatif, $actuel, $hashActuel, $contenu, $message, $origine, $absolu): VersionCode {
            // Sauvegarde AVANT toute écriture : la version d'origine n'est conservée qu'une fois.
            if (! VersionCode::query()->where('chemin', $relatif)->exists()) {
                VersionCode::query()->create([
                    'chemin' => $relatif, 'user_id' => null, 'origine' => 'origine', 'message' => 'Version d’origine',
                    'hash' => $hashActuel, 'taille' => strlen($actuel), 'contenu' => $actuel,
                ]);
            }

            $this->ecrireAtomiquement($absolu, $contenu);

            return VersionCode::query()->create([
                'chemin' => $relatif, 'user_id' => $auteur->id, 'origine' => $origine, 'message' => Str::limit($message, 255, ''),
                'hash' => hash('sha256', $contenu), 'taille' => strlen($contenu), 'contenu' => $contenu,
                'github_statut' => $this->github->actif() ? 'en_attente' : 'sans',
            ]);
        });

        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($absolu, true);
        }

        $this->audit->enregistrer(
            $origine === 'restauration' ? 'code.restaurer' : 'code.enregistrer',
            ['type' => 'fichier', 'id' => $relatif],
            ['hash' => $hashActuel],
            ['hash' => $version->hash, 'version' => $version->id],
            $message,
        );

        $this->github->synchroniser($version);
        $this->alerter($auteur, $relatif, $message);

        return ['version' => $version->refresh(), 'hash' => $version->hash, 'verification' => config('support-code.verification_urls')];
    }

    /**
     * Restaure une ancienne version : une NOUVELLE version est créée, l'historique n'est jamais écrasé.
     *
     * @return array{version: VersionCode, hash: string, verification: list<string>}
     */
    public function restaurer(User $auteur, VersionCode $ancienne, string $hashAvant, ?string $message = null): array
    {
        return $this->enregistrer(
            $auteur,
            $ancienne->chemin,
            $ancienne->contenu,
            $hashAvant,
            $message !== null && trim($message) !== '' ? $message : "Restauration de la version #{$ancienne->id}",
            'restauration',
        );
    }

    private function verifierTaille(string $contenu): void
    {
        if (strlen($contenu) > config('support-code.taille_max_octets')) {
            throw new CodeException('Fichier trop volumineux (512 Ko au plus).', 413);
        }
    }

    private function controlerSyntaxe(string $relatif, string $contenu): void
    {
        $minuscule = strtolower($relatif);

        if (str_ends_with($minuscule, '.blade.php')) {
            try {
                $compile = Blade::compileString($contenu);
            } catch (\Throwable $exception) {
                throw new CodeException('Blade invalide : '.$exception->getMessage(), 422);
            }

            $this->controlerPhp($compile, 'Blade invalide');

            return;
        }

        if (str_ends_with($minuscule, '.php')) {
            $this->controlerPhp($contenu, 'PHP invalide');
            $this->controlerDeclaration($minuscule, $relatif, $contenu);

            return;
        }

        if (str_ends_with($minuscule, '.json')) {
            try {
                json_decode($contenu, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException $exception) {
                throw new CodeException('JSON invalide : '.$exception->getMessage(), 422);
            }
        }
    }

    /** Analyse seule du code (aucune exécution) : le tokenizer lève ParseError sur une erreur de syntaxe. */
    private function controlerPhp(string $code, string $libelle): void
    {
        try {
            token_get_all($code, TOKEN_PARSE);
        } catch (\ParseError $erreur) {
            throw new CodeException("{$libelle}, ligne {$erreur->getLine()} : {$erreur->getMessage()}", 422, ['ligne' => $erreur->getLine()]);
        }
    }

    private function controlerDeclaration(string $minuscule, string $relatif, string $contenu): void
    {
        $jetons = token_get_all($contenu);

        if (str_starts_with($minuscule, 'config/') || str_starts_with($minuscule, 'lang/')) {
            foreach ($jetons as $jeton) {
                if (is_array($jeton) && $jeton[0] === T_RETURN) {
                    return;
                }
            }

            throw new CodeException('Ce fichier doit retourner un tableau (return [...]), sinon le site ne démarrerait plus.', 422);
        }

        if (! str_starts_with($minuscule, 'app/')) {
            return;
        }

        $attendu = pathinfo($relatif, PATHINFO_FILENAME);
        $precedent = null;
        $total = count($jetons);

        for ($i = 0; $i < $total; $i++) {
            $jeton = $jetons[$i];

            if (is_array($jeton) && in_array($jeton[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            $type = is_array($jeton) ? $jeton[0] : $jeton;

            if (in_array($type, [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM], true) && ! in_array($precedent, [T_DOUBLE_COLON, T_NEW], true)) {
                $suivant = $i + 1;

                while ($suivant < $total && is_array($jetons[$suivant]) && $jetons[$suivant][0] === T_WHITESPACE) {
                    $suivant++;
                }

                if ($suivant < $total && is_array($jetons[$suivant]) && $jetons[$suivant][0] === T_STRING && $jetons[$suivant][1] === $attendu) {
                    return;
                }
            }

            $precedent = $type;
        }

        throw new CodeException("Ce fichier doit déclarer « {$attendu} » comme son nom l'indique, sinon le site ne le chargerait plus.", 422);
    }

    private function ecrireAtomiquement(string $absolu, string $contenu): void
    {
        $temporaire = $absolu.'.tmp-'.bin2hex(random_bytes(6));
        $permissions = @fileperms($absolu);

        if (file_put_contents($temporaire, $contenu, LOCK_EX) === false) {
            @unlink($temporaire);

            throw new CodeException('Écriture impossible sur ce serveur.', 500);
        }

        if ($permissions !== false) {
            @chmod($temporaire, $permissions & 0777);
        }

        if (! @rename($temporaire, $absolu)) {
            @unlink($temporaire);

            throw new CodeException('Remplacement du fichier impossible sur ce serveur.', 500);
        }
    }

    private function alerter(User $auteur, string $chemin, string $message): void
    {
        $adresse = config('support-code.alerte_email');

        if (! is_string($adresse) || $adresse === '') {
            return;
        }

        try {
            Mail::raw("{$auteur->name} a modifié « {$chemin} » en production.\n\nMessage : {$message}", fn ($mail) => $mail->to($adresse)->subject('[Paroisses] Modification de code en ligne'));
        } catch (\Throwable $exception) {
            Log::warning('Alerte e-mail du support non envoyée : '.$exception->getMessage());
        }
    }
}
