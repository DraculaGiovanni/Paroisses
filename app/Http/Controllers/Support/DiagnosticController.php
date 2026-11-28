<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Services\AuditSupport;
use App\Services\DiagnosticHebergement;
use Inertia\Inertia;
use Inertia\Response;

class DiagnosticController extends Controller
{
    public function index(DiagnosticHebergement $diagnostic, AuditSupport $audit): Response
    {
        $sections = $diagnostic->executer();

        $resume = collect($sections)->flatMap(fn (array $section) => $section['tests'])->countBy('statut')->all();
        $audit->enregistrer('diagnostic.execute', ['type' => 'diagnostic', 'id' => 'hebergement'], apres: ['resultats' => $resume]);

        return Inertia::render('Support/Diagnostic', [
            'sections' => $sections,
            'rapport' => $diagnostic->texte($sections),
        ]);
    }
}
