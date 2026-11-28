<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Services\AuditSupport;
use App\Services\DeuxFacteursSupport;
use App\Support\Totp;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Activation et vérification de la 2FA (TOTP) du rôle support.
 */
class DeuxFacteursController extends Controller
{
    public function __construct(
        private readonly DeuxFacteursSupport $deuxFacteurs,
        private readonly AuditSupport $audit,
    ) {}

    public function activer(Request $request): Response|RedirectResponse
    {
        if ($request->user()->totp_confirme_le !== null) {
            return redirect()->route('support.accueil');
        }

        $secret = $request->session()->get('support_totp_provisoire');
        if (! is_string($secret)) {
            $secret = Totp::genererSecret();
            $request->session()->put('support_totp_provisoire', $secret);
        }

        return Inertia::render('Support/DeuxFacteurs/Activer', [
            'secret' => trim(chunk_split($secret, 4, ' ')),
            'qr_url' => route('support.2fa.qr'),
        ]);
    }

    /** QR code servi par une route authentifiée, jamais mis en cache. */
    public function qr(Request $request): HttpResponse
    {
        $secret = $request->session()->get('support_totp_provisoire');
        abort_unless(is_string($secret), 404);

        $uri = Totp::uri($secret, $request->user()->email, (string) config('app.name', 'Paroisses'));
        $svg = (new Writer(new ImageRenderer(new RendererStyle(240, 1), new SvgImageBackEnd)))->writeString($uri);

        return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'no-store, private']);
    }

    public function confirmerActivation(Request $request): RedirectResponse
    {
        $utilisateur = $request->user();
        $secret = $request->session()->get('support_totp_provisoire');
        $donnees = $request->validate(['code' => ['required', 'string', 'max:12']], ['code.required' => 'Saisissez le code à 6 chiffres affiché dans votre application.']);

        if (! is_string($secret) || $utilisateur->totp_confirme_le !== null) {
            return redirect()->route('support.2fa.activer');
        }

        $pas = Totp::verifier($secret, $donnees['code']);

        if ($pas === null) {
            return back()->withErrors(['code' => 'Code incorrect. Vérifiez l’heure de votre téléphone et réessayez.']);
        }

        $utilisateur->forceFill([
            'totp_secret' => $secret,
            'totp_confirme_le' => now(),
            'totp_dernier_pas' => $pas,
            'echecs_2fa' => 0,
            'verrouille_jusqua' => null,
        ])->save();

        $codes = $this->deuxFacteurs->genererCodesSecours($utilisateur);
        $request->session()->forget('support_totp_provisoire');
        $request->session()->regenerate();
        $this->deuxFacteurs->validerSession();
        $this->audit->enregistrer('2fa.active', $utilisateur, acteur: $utilisateur);

        // Les codes ne sont montrés qu'une fois, via la session.
        return redirect()->route('support.2fa.codes')->with('codes_secours', $codes);
    }

    public function codes(Request $request): Response|RedirectResponse
    {
        $codes = $request->session()->pull('codes_secours');

        if (! is_array($codes)) {
            return redirect()->route('support.accueil');
        }

        return Inertia::render('Support/DeuxFacteurs/Codes', ['codes' => $codes]);
    }

    public function verifier(Request $request): Response|RedirectResponse
    {
        if ($request->user()->totp_confirme_le === null) {
            return redirect()->route('support.2fa.activer');
        }

        return Inertia::render('Support/DeuxFacteurs/Verifier', [
            'retour' => $this->retourSur($request->query('retour')),
            'verrouille_jusqua' => $this->deuxFacteurs->estVerrouille($request->user())
                ? $request->user()->verrouille_jusqua->timezone('Africa/Porto-Novo')->format('H:i')
                : null,
        ]);
    }

    public function valider(Request $request): RedirectResponse
    {
        $utilisateur = $request->user();
        $donnees = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'secours' => ['sometimes', 'boolean'],
            'retour' => ['nullable', 'string', 'max:300'],
        ], ['code.required' => 'Saisissez votre code.']);

        if ($this->deuxFacteurs->estVerrouille($utilisateur)) {
            return back()->withErrors(['code' => 'Trop d’essais : compte verrouillé jusqu’à '.$utilisateur->verrouille_jusqua->timezone('Africa/Porto-Novo')->format('H:i').'.']);
        }

        $reauth = $request->session()->has('2fa_valide_le');

        if (! $this->deuxFacteurs->controler($utilisateur, $donnees['code'], (bool) ($donnees['secours'] ?? false))) {
            return back()->withErrors([
                'code' => $this->deuxFacteurs->estVerrouille($utilisateur)
                    ? 'Trop d’essais : compte verrouillé pour 15 minutes.'
                    : 'Code incorrect.',
            ]);
        }

        if (! $reauth) {
            $request->session()->regenerate();
        }

        $this->deuxFacteurs->validerSession();
        $this->audit->enregistrer($reauth ? '2fa.reauth' : '2fa.verifie', $utilisateur, acteur: $utilisateur);

        return redirect($this->retourSur($donnees['retour'] ?? null) ?? route('support.accueil'));
    }

    /** Seuls les chemins internes de l'espace support sont acceptés comme destination. */
    private function retourSur(mixed $retour): ?string
    {
        return is_string($retour) && preg_match('#^/support(/|$|\?)#', $retour) === 1 && ! str_contains($retour, '//') ? $retour : null;
    }
}
