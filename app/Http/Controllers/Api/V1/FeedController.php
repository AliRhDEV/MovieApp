<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\FeedItemResource;
use App\Services\ActivityFeedService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;

/** GET /api/v1/me/feed: the same activity as the feed page, with the same privacy rules (S4-06 FR-3, BR-3). */
class FeedController extends Controller
{
    private const PER_PAGE = 15;

    public function __invoke(Request $request, ActivityFeedService $feed): AnonymousResourceCollection
    {
        $activities = $feed->for($request->user())['activities'];
        $page = max(1, (int) $request->query('page', 1));

        return FeedItemResource::collection(new LengthAwarePaginator(
            $activities->forPage($page, self::PER_PAGE)->values(),
            $activities->count(),
            self::PER_PAGE,
            $page,
            ['path' => route('api.v1.feed')]
        ));
    }
}
