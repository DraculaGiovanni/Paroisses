<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Http\Requests\Super\StoreParoisseRequest;
use App\Models\Paroisse;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class ParoisseController extends Controller
{
    public function index()
    {
        return Inertia::render('Super/Paroisses/Index', [
            // Le compte de test du support ne voit que la paroisse de démonstration, et personne d'autre ne la voit.
            'paroisses' => Paroisse::withCount('users')
                ->where('est_test', auth()->user()?->compte_test_de !== null)
                ->orderBy('nom')
                ->get(['id', 'nom', 'slug', 'diocese']),
        ]);
    }

    public function create()
    {
        return Inertia::render('Super/Paroisses/Create');
    }

    public function store(StoreParoisseRequest $request)
    {
        $data = $request->validated();

        $localisation = $request->colonnesLocalisation();

        DB::transaction(function () use ($data, $localisation) {
            $paroisse = Paroisse::create($localisation + [
                'nom' => $data['nom'],
                'slug' => Paroisse::uniqueSlug($data['nom']),
                'diocese' => $data['diocese'] ?? null,
                'couleur_principale' => $data['couleur_principale'] ?? null,
            ]);

            User::create([
                'name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'password' => Hash::make($data['admin_password']),
                'paroisse_id' => $paroisse->id,
                'role' => 'admin',
            ]);
        });

        return redirect()->route('super.paroisses.index')
            ->with('success', 'Paroisse créée.');
    }
}
