<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Journal d'activité : qui a fait quoi, avec filtres par membre, par type et par période.
 */
class ActiviteController extends Controller
{
    private const PERIODES = [
        'aujourdhui' => 'Aujourd’hui',
        '7j' => '7 derniers jours',
        '30j' => '30 derniers jours',
        'tout' => 'Tout',
    ];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Activite::class);

        $now = Carbon::now('Africa/Porto-Novo');
        $estSuperAdmin = $request->user()->isSuperAdmin();

        $periode = array_key_exists($request->query('periode'), self::PERIODES) ? $request->query('periode') : 'tout';
        $membre = $request->integer('membre') ?: null;
        $type = is_string($request->query('type')) && $request->query('type') !== '' ? $request->query('type') : null;

        $activites = Activite::query()
            ->with(['user:id,name,role', 'paroisse:id,nom'])
            ->when($membre, fn ($query) => $query->where('user_id', $membre))
            ->when($type, fn ($query) => $query->where('cible_type', $type))
            ->when($periode === 'aujourdhui', fn ($query) => $query->where('created_at', '>=', $now->copy()->startOfDay()))
            ->when($periode === '7j', fn ($query) => $query->where('created_at', '>=', $now->copy()->subDays(7)))
            ->when($periode === '30j', fn ($query) => $query->where('created_at', '>=', $now->copy()->subDays(30)))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Activite $activite): array => [
                'id' => $activite->id,
                'action' => $activite->action,
                'label' => $activite->label(),
                'gravite' => $activite->gravite(),
                'utilisateur' => $activite->user?->name ?? 'Système',
                'role' => $activite->user?->role,
                'paroisse' => $estSuperAdmin ? $activite->paroisse?->nom : null,
                'cible_type' => $activite->cible_type,
                'jour' => $activite->created_at?->timezone('Africa/Porto-Novo')->toDateString(),
                'heure' => $activite->created_at?->timezone('Africa/Porto-Novo')->format('H:i'),
            ]);

        $equipe = User::query()
            ->whereIn('role', ['admin', 'secretariat'])
            ->when(! $estSuperAdmin, fn ($query) => $query->where('paroisse_id', $request->user()->paroisse_id))
            ->with('paroisse:id,nom')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role', 'actif', 'last_login_at', 'paroisse_id']);

        return Inertia::render('Admin/Activites/Index', [
            'activites' => $activites,
            'equipe' => $equipe->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'actif' => $user->actif,
                'paroisse' => $estSuperAdmin ? $user->paroisse?->nom : null,
                'derniere_connexion' => $user->last_login_at?->timezone('Africa/Porto-Novo')->format('d/m/Y H:i'),
            ])->all(),
            'stats' => [
                'membres' => $equipe->count(),
                'bannis' => $equipe->where('actif', false)->count(),
                'actions_aujourdhui' => Activite::query()->where('created_at', '>=', $now->copy()->startOfDay())->count(),
                'actions_7_jours' => Activite::query()->where('created_at', '>=', $now->copy()->subDays(7))->count(),
            ],
            'filtres' => ['membre' => $membre, 'type' => $type, 'periode' => $periode],
            'types' => Activite::query()->whereNotNull('cible_type')->distinct()->orderBy('cible_type')->pluck('cible_type')->all(),
            'periodes' => collect(self::PERIODES)->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])->values()->all(),
            'peut_voir_toutes_les_paroisses' => $estSuperAdmin,
            'peut_gerer_equipe' => true,
        ]);
    }
}
