<?php

namespace App\Support;

use App\Models\Don;
use App\Models\IntentionMesse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Preuves de paiement : capture d'écran, numéro de transaction et numéro du payeur.
 *
 * Une capture d'écran seule ne prouve rien (elle se falsifie). La vérification fiable
 * est la comparaison du numéro de transaction avec le SMS ou le relevé reçu par la paroisse.
 * L'application aide en refusant la réutilisation d'une même référence ou d'une même image.
 *
 * Les captures sont chiffrées sur le disque privé (jamais d'URL publique) et servies
 * uniquement aux personnes autorisées de la paroisse concernée.
 */
final class PreuvePaiement
{
    public const DISQUE = 'local';

    /** Formats d'image acceptés pour une capture d'écran. */
    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public const TAILLE_MAX_KO = 5120;

    /** Numéro de transaction Mobile Money ou référence de virement : lettres et chiffres. */
    public const MOTIF_REFERENCE = '/^[A-Za-z0-9._ -]{6,40}$/';

    public static function enregistrer(UploadedFile $fichier, int $paroisseId, string $dossier): string
    {
        $chemin = "preuves/{$dossier}/{$paroisseId}/".Str::uuid()->toString().'.enc';

        Storage::disk(self::DISQUE)->put($chemin, Crypt::encryptString((string) file_get_contents($fichier->getRealPath())));

        return $chemin;
    }

    /**
     * @return array{contenu: string, mime: string}|null
     */
    public static function lire(?string $chemin): ?array
    {
        if ($chemin === null || ! Storage::disk(self::DISQUE)->exists($chemin)) {
            return null;
        }

        $contenu = Crypt::decryptString(Storage::disk(self::DISQUE)->get($chemin));
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contenu) ?: 'application/octet-stream';

        return ['contenu' => $contenu, 'mime' => $mime];
    }

    public static function supprimer(?string $chemin): void
    {
        if ($chemin !== null) {
            Storage::disk(self::DISQUE)->delete($chemin);
        }
    }

    /**
     * Règles communes aux trois formulaires qui reçoivent une preuve de paiement.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function regles(int $paroisseId, bool $obligatoire, ?int $sauf = null): array
    {
        $presence = $obligatoire ? 'required' : 'nullable';

        return [
            'preuve' => [
                $presence,
                'file',
                'mimes:'.implode(',', self::EXTENSIONS),
                'max:'.self::TAILLE_MAX_KO,
                function (string $attribut, mixed $fichier, \Closure $echec) use ($paroisseId, $sauf): void {
                    if ($fichier instanceof UploadedFile && $fichier->isValid()
                        && self::dejaUtilisee($paroisseId, 'preuve_hash', self::empreinte($fichier), $sauf)) {
                        $echec('Cette capture d’écran a déjà été utilisée pour un autre paiement.');
                    }
                },
            ],
            'reference_paiement' => [
                $presence,
                'string',
                'regex:'.self::MOTIF_REFERENCE,
                function (string $attribut, mixed $valeur, \Closure $echec) use ($paroisseId, $sauf): void {
                    if (is_string($valeur) && self::dejaUtilisee($paroisseId, 'reference_paiement', self::normaliserReference($valeur), $sauf)) {
                        $echec('Ce numéro de transaction a déjà été utilisé pour un autre paiement.');
                    }
                },
            ],
            'numero_payeur' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s().-]{6,28}[0-9]$/'],
            'sms_paiement' => ['nullable', 'string', 'max:'.SmsMobileMoney::TAILLE_MAX],
        ];
    }

    public static function completerReferenceDepuisSms(FormRequest $requete): void
    {
        $sms = $requete->input('sms_paiement');

        if (! is_string($sms) || trim((string) $requete->input('reference_paiement')) !== '') {
            return;
        }

        $identifiant = SmsMobileMoney::identifiant($sms);

        if ($identifiant !== null) {
            $requete->merge(['reference_paiement' => $identifiant]);
        }
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'preuve.required' => 'La capture d’écran du paiement est obligatoire.',
            'preuve.mimes' => 'La preuve doit être une image (JPG, PNG ou WebP).',
            'preuve.max' => 'L’image ne doit pas dépasser 5 Mo.',
            'preuve.uploaded' => 'L’image n’a pas pu être envoyée (5 Mo maximum).',
            'reference_paiement.required' => 'Le numéro de transaction est obligatoire : il figure dans le SMS de confirmation de votre paiement.',
            'reference_paiement.regex' => 'Le numéro de transaction doit contenir 6 à 40 lettres ou chiffres.',
            'numero_payeur.regex' => 'Le numéro de téléphone du payeur n’est pas valide.',
            'sms_paiement.max' => 'Le SMS est trop long : 1 000 caractères au plus.',
        ];
    }

    /** Référence en majuscules et sans espace : « mp 24.11 abc » et « MP24.11ABC » sont la même. */
    public static function normaliserReference(string $reference): string
    {
        return strtoupper((string) preg_replace('/\s+/', '', $reference));
    }

    public static function empreinte(UploadedFile $fichier): string
    {
        return hash_file('sha256', $fichier->getRealPath());
    }

    /**
     * Une preuve déjà utilisée pour une autre demande ou un autre don non refusé.
     *
     * @param  'reference_paiement'|'preuve_hash'  $colonne
     */
    public static function dejaUtilisee(int $paroisseId, string $colonne, string $valeur, ?int $sauf = null): bool
    {
        $intentions = IntentionMesse::query()
            ->withoutGlobalScopes()
            ->where('paroisse_id', $paroisseId)
            ->where($colonne, $valeur)
            ->where('paiement_statut', '!=', 'refuse')
            ->when($sauf !== null, fn ($requete) => $requete->where('id', '!=', $sauf));

        $dons = Don::query()
            ->withoutGlobalScopes()
            ->where('paroisse_id', $paroisseId)
            ->where($colonne, $valeur)
            ->where('statut', '!=', 'refuse');

        return $intentions->exists() || $dons->exists();
    }
}
