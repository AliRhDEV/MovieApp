<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class WatchHistoryController extends Controller
{
    /** Show the signed-in user's watch history, most recently watched first. */
    public function index(Request $request): View
    {
        $entries = $request->user()
            ->watchHistory()
            ->with('movie')
            ->orderByDesc('watched_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('history.index', compact('entries'));
    }
}
