<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class CookedController extends Controller
{
    /**
     * Recently cooked history for the current user, newest first.
     */
    public function index(Request $request): View
    {
        $entries = $request->user()
            ->cookedEntries()
            ->with('recipe')
            ->latest('cooked_at')
            ->latest('id')
            ->paginate(20);

        return view('cooked.index', [
            'entries' => $entries,
        ]);
    }
}
