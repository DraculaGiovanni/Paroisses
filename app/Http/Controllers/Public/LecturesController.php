<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicParoisseResource;
use App\Models\Paroisse;
use App\Services\AelfReadingsService;
use App\Services\LiturgicalDayService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LecturesController extends Controller
{
    public function show(Request $request, Paroisse $paroisse, LiturgicalDayService $liturgy, AelfReadingsService $aelf): Response
    {
        $date = $this->requestedDate($request->query('date'));

        return Inertia::render('Public/Lectures', [
            'paroisse' => PublicParoisseResource::make($paroisse)->resolve($request),
            'date' => $date->toDateString(),
            'jour' => $liturgy->forDate($date, $paroisse->id),
            'lectures' => $aelf->forDate($date),
            'source' => ['nom' => 'AELF', 'url' => 'https://www.aelf.org'],
        ]);
    }

    private function requestedDate(mixed $value): Carbon
    {
        $today = LiturgicalDayService::today();

        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return $today;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $value, LiturgicalDayService::TIMEZONE);

        // Les dates impossibles (2026-02-31) ou trop éloignées retombent sur aujourd'hui.
        if ($date === false || $date->toDateString() !== $value || abs($date->diffInDays($today)) > 400) {
            return $today;
        }

        return $date;
    }
}
