<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
                'paroisse' => fn () => $request->user()?->paroisse?->only('id', 'nom', 'slug', 'logo_path'),
            ],
            // Images du carrousel des pages d'authentification : toutes les images
            // déposées dans public/image sont découvertes automatiquement.
            // Le .jfif est exclu : le serveur ne le diffuse pas (réponse 404).
            'auth_images' => fn () => collect(glob(public_path('image').'/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [])
                ->map(static fn (string $path): string => '/image/'.rawurlencode(basename($path)))
                ->values()
                ->all(),
            // Vidéo de fond de la page d'accueil, découverte automatiquement dans public/image.
            'accueil_video' => function () {
                $video = collect(glob(public_path('image').'/*.{mp4,webm,ogv}', GLOB_BRACE) ?: [])->first();

                return $video ? '/image/'.rawurlencode(basename($video)) : null;
            },
        ];
    }
}
