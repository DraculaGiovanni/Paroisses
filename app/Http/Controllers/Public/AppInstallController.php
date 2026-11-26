<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StorePushSubscriptionRequest;
use App\Http\Resources\PublicParoisseResource;
use App\Models\Paroisse;
use App\Models\PushSubscription;
use App\Support\AccentColor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AppInstallController extends Controller
{
    /**
     * Page d'installation de l'application, rattachée à une paroisse.
     */
    public function show(Paroisse $paroisse): Response
    {
        return Inertia::render('Public/AppInstall', [
            'paroisse' => PublicParoisseResource::make($paroisse)->resolve(request()),
            'vapid_public_key' => config('webpush.vapid.public_key'),
            'push_enabled' => filled(config('webpush.vapid.public_key'))
                && filled(config('webpush.vapid.private_key')),
        ]);
    }

    /**
     * Manifeste PWA propre à la paroisse (nom, couleur, icônes).
     */
    public function manifest(Paroisse $paroisse): JsonResponse
    {
        return response()->json([
            'name' => $paroisse->nom.' — Application',
            'short_name' => Str::limit($paroisse->nom, 12, ''),
            'description' => 'Les actualités et les horaires de votre paroisse, directement sur votre téléphone.',
            'lang' => 'fr',
            'start_url' => route('paroisse.show', $paroisse),
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#FDFBF7',
            'theme_color' => AccentColor::normalize($paroisse->couleur_principale),
            // Le logo de la paroisse devient l'icône installée. Faute de
            // redimensionnement côté serveur, sa taille est déclarée « any ».
            'icons' => array_merge(
                $paroisse->logo_path ? [$this->logoIcon($paroisse)] : [],
                $this->defaultIcons(),
            ),
        ], 200, [
            'Content-Type' => 'application/manifest+json',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function defaultIcons(): array
    {
        return [
            ['src' => '/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => '/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => '/icons/icon-maskable-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'maskable'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function logoIcon(Paroisse $paroisse): array
    {
        $extension = strtolower(pathinfo($paroisse->logo_path, PATHINFO_EXTENSION));

        return [
            'src' => Storage::url($paroisse->logo_path),
            'sizes' => 'any',
            'type' => match ($extension) {
                'jpg', 'jpeg' => 'image/jpeg',
                'webp' => 'image/webp',
                default => 'image/png',
            },
            'purpose' => 'any maskable',
        ];
    }

    /**
     * Enregistre (ou remplace) l'abonnement Web Push de cet appareil.
     */
    public function subscribe(StorePushSubscriptionRequest $request, Paroisse $paroisse): JsonResponse
    {
        $data = $request->validated();

        PushSubscription::forParoisse($paroisse->id)
            ->where('device_id', $data['device_id'])
            ->delete();

        // La paroisse vient de l'URL, pas de l'utilisateur : un fidèle connecté
        // (sans paroisse) ou le membre d'une autre paroisse peut s'abonner.
        PushSubscription::withoutEvents(fn () => PushSubscription::updateOrCreate(
            ['endpoint' => $data['endpoint']],
            [
                'paroisse_id' => $paroisse->id,
                'user_id' => $request->user()?->id,
                'device_id' => $data['device_id'],
                'p256dh_key' => $data['p256dh'],
                'auth_token' => $data['auth'],
            ]
        ));

        return response()->json(['ok' => true]);
    }

    /**
     * Supprime l'abonnement Web Push de cet appareil.
     */
    public function unsubscribe(Request $request, Paroisse $paroisse): JsonResponse
    {
        $validated = $request->validate([
            'device_id' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
        ]);

        PushSubscription::forParoisse($paroisse->id)
            ->where('device_id', $validated['device_id'])
            ->delete();

        return response()->json(['ok' => true]);
    }
}
