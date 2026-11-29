<?php

namespace App\Http\Controllers;

use App\Services\ActivityFeedService;
use App\Services\FollowSuggestionService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class FeedController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request, ActivityFeedService $feed, FollowSuggestionService $suggestions): View
    {
        $viewer = $request->user();
        ['following_count' => $followingCount, 'activities' => $activities] = $feed->for($viewer);

        $page = max(1, (int) $request->query('page', 1));

        $paginator = new LengthAwarePaginator(
            $activities->forPage($page, self::PER_PAGE)->values(),
            $activities->count(),
            self::PER_PAGE,
            $page,
            ['path' => route('feed.index')]
        );

        return view('feed.index', [
            'activities' => $paginator,
            'followingCount' => $followingCount,
            // «Who to follow» card: the top 3 (S3-24).
            'suggestions' => $suggestions->top($viewer, 3),
        ]);
    }
}
