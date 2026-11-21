<?php

namespace App\Http\Controllers;

use App\Services\LeaderboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function index(Request $request, LeaderboardService $leaderboard): View
    {
        $period = $request->validate([
            'period' => ['nullable', 'in:week,month,all'],
        ])['period'] ?? 'month';

        $rankings = $leaderboard->rankings($period);
        $topReviewers = $rankings->take(20);
        $viewer = $request->user();

        $myPosition = $rankings->search(fn (object $row): bool => (int) $row->id === $viewer->id);
        $myRank = $myPosition !== false && $myPosition >= 20
            ? ['position' => $myPosition + 1, 'score' => (int) $rankings[$myPosition]->score]
            : null;

        $followingIds = $viewer->following()
            ->whereIn('users.id', $topReviewers->pluck('id'))
            ->pluck('users.id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        return view('leaderboard.index', compact('period', 'topReviewers', 'myRank', 'followingIds'));
    }
}
