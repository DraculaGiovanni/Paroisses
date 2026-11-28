<?php

use App\Http\Middleware\AuditerModeTest;
use App\Http\Middleware\AuditerRequetesSupport;
use App\Http\Middleware\EnsurePasswordChangeRequired;
use App\Http\Middleware\EnsureSupportTwoFactor;
use App\Http\Middleware\EnsureUserBelongsToParoisse;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureUserIsSupport;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ReauthRecent;
use App\Http\Middleware\SecureHeaders;
use App\Http\Middleware\ShareInertiaData;
use App\Http\Middleware\SuivreActivite;
use App\Support\Permission;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            SecureHeaders::class,
            EnsureUserIsActive::class,
            EnsurePasswordChangeRequired::class,
            ShareInertiaData::class,
            SuivreActivite::class,
            AuditerModeTest::class,
        ]);

        // Le code envoyé par l'éditeur doit rester intact : sans cela une fin de ligne finale serait retirée.
        $middleware->trimStrings(except: ['code']);
        $middleware->convertEmptyStringsToNull(except: [fn ($request): bool => $request->routeIs('support.code.*')]);

        // Enregistrer l'alias pour le middleware d'isolation des paroisses
        $middleware->alias([
            'paroisse.isolation' => EnsureUserBelongsToParoisse::class,
            'support' => EnsureUserIsSupport::class,
            'audit.support' => AuditerRequetesSupport::class,
            '2fa' => EnsureSupportTwoFactor::class,
            'reauth' => ReauthRecent::class,
        ]);
    })
    ->booted(function (): void {
        RateLimiter::for('intentions.creation', function (Request $request): Limit {
            return Limit::perHour(5)->by($request->ip());
        });

        RateLimiter::for('intentions.suivi', function (Request $request): Limit {
            return Limit::perMinutes(10, 10)->by($request->ip());
        });

        RateLimiter::for('intentions.preuve', function (Request $request): Limit {
            return Limit::perHour(10)->by($request->ip());
        });

        RateLimiter::for('sacrements.creation', function (Request $request): Limit {
            return Limit::perHour(5)->by($request->ip());
        });

        RateLimiter::for('dons.creation', function (Request $request): Limit {
            return Limit::perHour(10)->by($request->ip());
        });

        RateLimiter::for('avis.creation', function (Request $request): Limit {
            return Limit::perHour(3)->by($request->ip());
        });

        RateLimiter::for('app.abonnement', function (Request $request): Limit {
            return Limit::perMinutes(10, 10)->by($request->ip());
        });

        RateLimiter::for('inscription.creation', function (Request $request): Limit {
            return Limit::perHour(5)->by($request->ip());
        });

        RateLimiter::for('reminders.cron', function (Request $request): Limit {
            return Limit::perMinute(20)->by($request->ip());
        });

        RateLimiter::for('rendezvous.creation', function (Request $request): Limit {
            return Limit::perHour(5)->by($request->ip());
        });

        RateLimiter::for('message.cure.creation', function (Request $request): Limit {
            return Limit::perHour(3)->by($request->ip());
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Pages d'erreur à l'image de l'application (404, accès refusé, session expirée, panne).
        // En développement, les pannes gardent la page de diagnostic de Laravel.
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            $statut = $response->getStatusCode();

            if ($request->expectsJson() || app()->runningUnitTests() || ! in_array($statut, [403, 404, 419, 429, 500, 503], true)) {
                return $response;
            }

            if ($statut >= 500 && config('app.debug')) {
                return $response;
            }

            // Un membre de l'équipe qui n'a pas la permission voit laquelle demander au curé.
            $permissionManquante = $statut === 403 && $request->user()?->role === 'secretariat'
                ? Permission::pourRoute($request->route()?->getName())
                : null;

            return Inertia::render('Erreur', ['statut' => $statut, 'permission' => $permissionManquante?->libelle()])
                ->toResponse($request)
                ->setStatusCode($statut);
        });

        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            if (
                ! $request->is('register')
                && ! $request->is('p/*/intentions')
                && ! $request->is('p/*/intentions/suivi')
                && ! $request->is('p/*/avis')
                && ! $request->is('p/*/app/abonnement')
                && ! $request->is('p/*/rendez-vous')
                && ! $request->is('p/*/message-cure')
            ) {
                return null;
            }

            $message = match (true) {
                $request->is('register') => 'Trop de tentatives d’inscription. Veuillez réessayer dans une heure.',
                $request->is('p/*/intentions/suivi') => 'Trop de tentatives de suivi. Veuillez réessayer dans quelques minutes.',
                $request->is('p/*/avis') => 'Trop d’avis envoyés. Veuillez réessayer dans une heure.',
                $request->is('p/*/app/abonnement') => 'Trop de tentatives d’abonnement. Veuillez réessayer dans quelques minutes.',
                $request->is('p/*/rendez-vous') => 'Trop de demandes de rendez-vous. Veuillez réessayer dans une heure.',
                $request->is('p/*/message-cure') => 'Trop de messages envoyés. Veuillez réessayer dans une heure.',
                default => 'Trop de demandes de messe envoyées. Veuillez réessayer dans une heure.',
            };

            if ($request->header('X-Inertia') !== null || ! $request->expectsJson()) {
                return back()->withErrors(['rate_limit' => $message])->withInput();
            }

            return response()->json(['message' => $message], 429, $exception->getHeaders());
        });
    })->create();
