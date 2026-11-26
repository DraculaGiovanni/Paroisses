<?php

namespace App\Http\Controllers;

use App\Models\ConversationMessage;
use App\Models\MessageCure;
use App\Services\MessagerieService;
use App\Support\PiecesJointes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sert une pièce jointe de la messagerie : visible uniquement par le fidèle
 * concerné et par l'équipe de sa paroisse. Les fichiers sont chiffrés sur le
 * disque, jamais publics, et déchiffrés ici pour l'affichage.
 */
class FichierMessagerieController extends Controller
{
    public function __invoke(Request $request, ConversationMessage $message): Response
    {
        $user = $request->user();

        $autorise = $message->fidele_id === $user->id
            || ($user->paroisse_id !== null
                && $user->paroisse_id === $message->paroisse_id
                && Gate::allows('viewAny', MessageCure::class));

        abort_unless($autorise, 404);
        abort_unless($message->aUnFichier(), 404);

        $disque = Storage::disk(MessagerieService::DISQUE);
        abort_unless($disque->exists($message->fichier_chemin), 404);

        try {
            $contenu = $message->fichier_chiffre
                ? Crypt::decryptString($disque->get($message->fichier_chemin))
                : $disque->get($message->fichier_chemin);
        } catch (DecryptException) {
            abort(404);
        }

        $affichable = PiecesJointes::peutEtreAffiche($message->fichier_mime) && ! $request->boolean('telecharger');
        $nom = (string) $message->fichier_nom;
        $taille = strlen($contenu);
        $debut = 0;
        $fin = $taille - 1;
        $statut = 200;

        $entetes = [
            'Content-Type' => $affichable ? $message->fichier_mime : 'application/octet-stream',
            'Content-Disposition' => HeaderUtils::makeDisposition(
                $affichable ? HeaderUtils::DISPOSITION_INLINE : HeaderUtils::DISPOSITION_ATTACHMENT,
                $nom,
                preg_replace('/[^\x20-\x7E]/', '_', str_replace('%', '_', $nom)) ?: 'fichier',
            ),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
            'Accept-Ranges' => 'bytes',
        ];

        // Lecture partielle : Safari et la plupart des lecteurs audio/vidéo l'exigent.
        if (preg_match('/^bytes=(\d*)-(\d*)$/', (string) $request->header('Range'), $morceau) === 1 && ($morceau[1] !== '' || $morceau[2] !== '')) {
            if ($morceau[1] === '') {
                $debut = max(0, $taille - (int) $morceau[2]);
            } else {
                $debut = (int) $morceau[1];
                $fin = $morceau[2] !== '' ? min((int) $morceau[2], $taille - 1) : $fin;
            }

            if ($debut > $fin || $debut >= $taille) {
                return response('', 416, ['Content-Range' => "bytes */{$taille}"]);
            }

            $statut = 206;
            $entetes['Content-Range'] = "bytes {$debut}-{$fin}/{$taille}";
        }

        $extrait = substr($contenu, $debut, $fin - $debut + 1);
        $entetes['Content-Length'] = (string) strlen($extrait);

        return response($extrait, $statut, $entetes);
    }
}
