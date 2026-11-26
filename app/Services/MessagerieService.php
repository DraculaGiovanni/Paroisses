<?php

namespace App\Services;

use App\Events\NotificationFideleCree;
use App\Jobs\SendNotificationPush;
use App\Jobs\SendUserPush;
use App\Models\ConversationMessage;
use App\Models\NotificationFidele;
use App\Models\Paroisse;
use App\Models\User;
use App\Support\PiecesJointes;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Cœur de la messagerie fidèle ↔ curé : envoi (texte, vocal, fichier, réponse à un
 * message), accusés de lecture, suppression et mise en forme du fil.
 * Toute lecture ou écriture est bornée par (paroisse_id, fidele_id).
 */
class MessagerieService
{
    public const DISQUE = 'local';

    public const TIMEZONE = 'Africa/Porto-Novo';

    public function envoyer(
        User $auteur,
        int $paroisseId,
        int $fideleId,
        string $sens,
        ?string $corps,
        ?UploadedFile $fichier = null,
        bool $vocal = false,
        ?int $duree = null,
        ?int $reponseAId = null,
    ): ConversationMessage {
        if ($reponseAId !== null) {
            $existe = ConversationMessage::query()
                ->conversation($paroisseId, $fideleId)
                ->whereKey($reponseAId)
                ->exists();

            if (! $existe) {
                throw ValidationException::withMessages(['reponse_a_id' => 'Le message cité est introuvable.']);
            }
        }

        $attributs = [
            'paroisse_id' => $paroisseId,
            'fidele_id' => $fideleId,
            'auteur_id' => $auteur->id,
            'sens' => $sens,
            'type' => 'texte',
            'corps' => ($corps = trim((string) $corps)) !== '' ? $corps : null,
            'reponse_a_id' => $reponseAId,
        ];

        if ($fichier !== null) {
            $mime = PiecesJointes::mime($fichier, $vocal);
            $type = PiecesJointes::type($mime, $vocal);
            // Le contenu est chiffré sur le disque : un fichier copié sans la clé reste illisible.
            $chemin = "messagerie/{$paroisseId}/{$fideleId}/".Str::uuid()->toString().'.enc';
            Storage::disk(self::DISQUE)->put($chemin, Crypt::encryptString((string) file_get_contents($fichier->getRealPath())));

            $attributs = [...$attributs,
                'type' => $type,
                'fichier_chemin' => $chemin,
                'fichier_nom' => PiecesJointes::nomAffichable($fichier->getClientOriginalName()),
                'fichier_mime' => $mime,
                'fichier_taille' => $fichier->getSize(),
                'fichier_chiffre' => true,
                'duree' => $type === 'audio' ? $duree : null,
            ];
        }

        $message = ConversationMessage::query()->create($attributs);

        $this->notifier($message);

        return $message;
    }

    /**
     * Marque comme lus les messages reçus par le lecteur (ceux envoyés par l'autre côté).
     */
    public function marquerLus(int $paroisseId, int $fideleId, string $sensLecteur): int
    {
        $sensEnvoyeParLAutre = $sensLecteur === ConversationMessage::SENS_FIDELE
            ? ConversationMessage::SENS_CURE
            : ConversationMessage::SENS_FIDELE;

        return ConversationMessage::query()
            ->conversation($paroisseId, $fideleId)
            ->where('sens', $sensEnvoyeParLAutre)
            ->whereNull('lu_le')
            ->update(['lu_le' => Carbon::now(self::TIMEZONE)]);
    }

    /** Suppression « pour tous » : le fichier et le texte disparaissent, une trace reste. */
    public function supprimer(ConversationMessage $message): void
    {
        if ($message->fichier_chemin !== null) {
            Storage::disk(self::DISQUE)->delete($message->fichier_chemin);
        }

        $message->forceFill([
            'corps' => null,
            'fichier_chemin' => null,
            'fichier_nom' => null,
            'fichier_mime' => null,
            'fichier_taille' => null,
            'duree' => null,
            'supprime_le' => Carbon::now(self::TIMEZONE),
        ])->save();
    }

    /**
     * Les 150 derniers messages, du plus ancien au plus récent.
     *
     * @return array<int, array<string, mixed>>
     */
    public function fil(int $paroisseId, int $fideleId, string $pointDeVue, string $nomFidele): array
    {
        return ConversationMessage::query()
            ->conversation($paroisseId, $fideleId)
            ->with('reponseA:id,sens,type,corps,fichier_nom,duree,supprime_le')
            ->orderByDesc('id')
            ->limit(150)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (ConversationMessage $message): array => $this->formater($message, $pointDeVue, $nomFidele))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function formater(ConversationMessage $message, string $pointDeVue, string $nomFidele): array
    {
        $date = $message->created_at->copy()->timezone(self::TIMEZONE);
        $supprime = $message->estSupprime();
        $citation = $message->reponseA;

        return [
            'id' => $message->id,
            'mine' => $message->sens === $pointDeVue,
            'sens' => $message->sens,
            'type' => $message->type,
            'supprime' => $supprime,
            'corps' => $supprime ? null : $message->corps,
            'fichier' => $message->aUnFichier() ? [
                'url' => route('messagerie.fichier', $message->id),
                'nom' => $message->fichier_nom,
                'mime' => $message->fichier_mime,
                'taille' => $message->fichier_taille,
                'duree' => $message->duree,
                'apercu' => PiecesJointes::peutEtreAffiche($message->fichier_mime),
            ] : null,
            'reponse_a' => $citation ? [
                'id' => $citation->id,
                'auteur' => $citation->sens === $pointDeVue ? 'Vous' : ($citation->sens === ConversationMessage::SENS_CURE ? 'Le curé' : $nomFidele),
                'apercu' => $citation->estSupprime() ? 'Message supprimé' : $this->apercu($citation),
            ] : null,
            'lu' => $message->lu_le !== null,
            'heure' => $date->format('H:i'),
            'jour' => $date->toDateString(),
            'jour_label' => $date->translatedFormat('l j F Y'),
        ];
    }

    /** Résumé court : jamais de contenu privé dans les notifications poussées, mais utile dans l'application. */
    public function apercu(ConversationMessage $message): string
    {
        $legende = $message->corps !== null ? Str::limit(Str::squish($message->corps), 120) : null;

        return match ($message->type) {
            'audio' => '🎤 Message vocal'.($message->duree ? ' ('.intdiv($message->duree, 60).':'.str_pad((string) ($message->duree % 60), 2, '0', STR_PAD_LEFT).')' : ''),
            'image' => '📷 Photo'.($legende ? ' · '.$legende : ''),
            'video' => '🎥 Vidéo'.($legende ? ' · '.$legende : ''),
            'document' => '📎 '.($message->fichier_nom ?? 'Document').($legende ? ' · '.$legende : ''),
            default => $legende ?? '',
        };
    }

    private function notifier(ConversationMessage $message): void
    {
        if ($message->sens === ConversationMessage::SENS_FIDELE) {
            SendNotificationPush::dispatch(
                $message->paroisse_id,
                'Nouveau message',
                'Un fidèle a écrit au curé.',
                route('admin.messagerie.show', $message->fidele_id),
                'conversation-'.$message->fidele_id,
            );

            return;
        }

        $slug = Paroisse::query()->whereKey($message->paroisse_id)->value('slug');
        $url = route('compte.messages', $slug ? ['paroisse' => $slug] : []);

        // Le contenu du message ne figure jamais dans une notification : il reste chiffré dans la conversation.
        $apercu = 'Vous avez un nouveau message du curé.';

        // Premier échange : la paroisse du curé devient celle du fidèle, pour qu'il retrouve la conversation.
        User::query()->whereKey($message->fidele_id)->whereNull('paroisse_suivie_id')
            ->update(['paroisse_suivie_id' => $message->paroisse_id]);

        // Une seule notification non lue par conversation : pas de pile de « Réponse du curé ».
        $existante = NotificationFidele::pourUtilisateur($message->fidele_id)
            ->nonLues()
            ->where('type', 'message_cure_reponse')
            ->where('paroisse_id', $message->paroisse_id)
            ->first();

        if ($existante !== null) {
            $existante->forceFill(['message' => $apercu, 'created_at' => Carbon::now(self::TIMEZONE)])->save();
        } else {
            $notification = NotificationFidele::withoutEvents(fn () => NotificationFidele::create([
                'paroisse_id' => $message->paroisse_id,
                'user_id' => $message->fidele_id,
                'type' => 'message_cure_reponse',
                'titre' => 'Message du curé',
                'message' => $apercu,
                'donnees' => ['urls' => ['message' => $url]],
            ]));

            NotificationFideleCree::dispatch($notification);
        }

        SendUserPush::dispatch(
            $message->fidele_id,
            'Message du curé',
            'Le curé vous a écrit.',
            $url,
            'conversation-'.$message->paroisse_id,
        );
    }
}
