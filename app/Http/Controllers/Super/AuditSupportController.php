<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Support\AuditController;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * Le super admin surveille le journal d'audit du support : lecture seule, rien d'autre du support.
 */
class AuditSupportController extends Controller
{
    public function index(Request $request, AuditController $audit): Response
    {
        return $audit->afficher($request, [
            'index' => route('super.audit-support.index'),
            'verifier' => route('super.audit-support.verifier'),
            'export' => null,
        ], true);
    }
}
