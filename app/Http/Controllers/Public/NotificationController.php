<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\NotificationFidele;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NotificationController extends Controller
{
    public function marquerLue(Request $request, int $notification): RedirectResponse
    {
        $notificationFidele = NotificationFidele::pourUtilisateur($request->user()->id)->findOrFail($notification);
        Gate::authorize('update', $notificationFidele);

        $notificationFidele->marquerLue();

        return back()->with('success', 'Notification marquée comme lue.');
    }
}
