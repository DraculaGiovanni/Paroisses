<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccueilController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Support/Accueil', [
            'deux_facteurs_actif' => $request->user()->totp_confirme_le !== null,
        ]);
    }
}
