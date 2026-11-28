<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecureHeaders
{
    /**
     * Handle an incoming request.
     *
     * Ajoute des headers de sécurité à toutes les réponses.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Headers de sécurité de base
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(self), geolocation=(self), payment=(), usb=()');

        // Pas de politique en local : le serveur de développement Vite sert des scripts depuis un autre port.
        if (! app()->environment('local')) {
            $response->headers->set('Content-Security-Policy', $this->politique($request));
        }

        // En production, force HTTPS
        if (app()->environment('production')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    /**
     * Politique de contenu : tout vient du site lui-même, sauf les polices (Bunny Fonts) et les tuiles de carte.
     * Le CDN jsDelivr n'est autorisé que sur la page de l'éditeur de code (Monaco), jamais ailleurs.
     */
    private function politique(Request $request): string
    {
        $cdn = $request->routeIs('support.editeur') ? ' https://cdn.jsdelivr.net' : '';

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline'{$cdn}",
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net{$cdn}",
            "font-src 'self' data: https://fonts.bunny.net{$cdn}",
            "img-src 'self' data: blob: https:",
            "media-src 'self' blob: data:",
            "connect-src 'self'{$cdn}",
            "worker-src 'self' blob:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);
    }
}
