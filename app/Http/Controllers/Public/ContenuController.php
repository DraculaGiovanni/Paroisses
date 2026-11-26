<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicParoisseResource;
use App\Models\Contenu;
use App\Models\Paroisse;
use App\Services\LiturgicalDayService;
use App\Support\Chapelet;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContenuController extends Controller
{
    public function prieres(Request $request, Paroisse $paroisse): Response
    {
        return Inertia::render('Public/Contenu/Prieres', [
            'paroisse' => PublicParoisseResource::make($paroisse)->resolve($request),
            'prieres' => $this->list('priere'),
        ]);
    }

    public function chapelet(Request $request, Paroisse $paroisse): Response
    {
        return Inertia::render('Public/Contenu/Chapelet', [
            'paroisse' => PublicParoisseResource::make($paroisse)->resolve($request),
            'mysteres' => $this->list('chapelet'),
            'slug_du_jour' => Chapelet::slugDuJour(LiturgicalDayService::today()),
            'prieres' => Contenu::query()
                ->where('categorie', 'priere')
                ->whereIn('slug', ['credo', 'notre-pere', 'je-vous-salue-marie', 'gloire-au-pere'])
                ->get(['slug', 'titre', 'corps'])
                ->keyBy('slug')
                ->map(fn (Contenu $priere): array => ['titre' => $priere->titre, 'corps' => $priere->corps])
                ->all(),
        ]);
    }

    public function page(Request $request, Paroisse $paroisse, string $slug): Response
    {
        $page = Contenu::query()->where('categorie', 'page')->where('slug', $slug)->firstOrFail();

        return Inertia::render('Public/Contenu/Page', [
            'paroisse' => PublicParoisseResource::make($paroisse)->resolve($request),
            'page' => $page->only(['slug', 'titre', 'corps']),
            'pages' => $this->list('page'),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function list(string $categorie): array
    {
        return Contenu::query()
            ->where('categorie', $categorie)
            ->orderBy('ordre')
            ->get(['slug', 'titre', 'corps'])
            ->toArray();
    }
}
