<!DOCTYPE html>
@php
    // La couleur affichée vient de la paroisse visible, puis de celle de
    // l'utilisateur connecté ; les pages sans paroisse gardent le défaut.
    $paroisseAccent = null;

    if (request()->routeIs('paroisse.*')) {
        $paroisseRoute = request()->route('paroisse');
        if (is_object($paroisseRoute) && isset($paroisseRoute->couleur_principale)) {
            $paroisseAccent = $paroisseRoute->couleur_principale;
        }
    } elseif (auth()->check() && auth()->user()->paroisse_id) {
        $paroisseAccent = auth()->user()->paroisse?->couleur_principale;
    }

    $couleurAccent = App\Support\AccentColor::normalize($paroisseAccent);
@endphp
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" style="{{ App\Support\AccentColor::cssDeclarations($paroisseAccent) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="{{ $couleurAccent }}">

        <script>
            (function () {
                try {
                    var stored = localStorage.getItem('paroisses_theme');
                    var dark = stored === 'dark' || (!stored && window.matchMedia('(prefers-color-scheme: dark)').matches);
                    document.documentElement.classList.toggle('dark', dark);
                    document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
                } catch (error) {}
            })();
        </script>

        @if (request()->routeIs('paroisse.*') && request()->route('paroisse'))
            @php($paroisseCourante = request()->route('paroisse'))
            <link rel="manifest" href="{{ route('paroisse.app.manifest', $paroisseCourante) }}">
        @endif

        <title inertia>{{ config('app.name', 'Paroisses') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
