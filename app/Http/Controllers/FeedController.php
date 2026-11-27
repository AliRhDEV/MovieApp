<?php

namespace App\Http\Controllers;

use App\Models\MovieList;
use App\Models\Review;
use App\Models\User;
use App\Services\FollowSuggestionService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class FeedController extends Controller
{
    private const PER_PAGE = 15;

    /** How many recent reviews and lists are looked at before they are merged. */
    private const SOURCE_LIMIT = 50;

    public function index(Request $request, FollowSuggestionService $suggestions): View
    {
        $viewer = $request->user();

        // Everyone the viewer follows, read once: the count for the empty state and the
        // privacy flags that decide whose activity may be shown.
        $following = $viewer->following()
            ->toBase()
            ->get(['users.id', 'users.is_blocked', 'users.is_profile_public', 'users.show_activity']);

        $followingCount = $following->count();

        // Same privacy rules as the profile page: blocked members, private
        // profiles and members who hide their activity never show up here.
        $authorIds = $following
            ->filter(fn (object $member) => ! $member->is_blocked && $member->is_profile_public && $member->show_activity)
            ->pluck('id');

        // Nobody to show activity from (a new member, for example): skip the queries below.
        $reviews = $authorIds->isEmpty() ? collect() : Review::query()
            ->whereIn('user_id', $authorIds)
            ->where('is_hidden', false)
            ->with('movie')
            ->latest()
            ->limit(self::SOURCE_LIMIT)
            ->get();

        $lists = $authorIds->isEmpty() ? collect() : MovieList::query()
            ->public()
            ->whereIn('user_id', $authorIds)
            ->withCount('movies')
            ->latest()
            ->limit(self::SOURCE_LIMIT)
            ->get();

        // Reviews and lists are written by the same few members, so the authors are loaded once for both.
        $writerIds = $reviews->pluck('user_id')->merge($lists->pluck('user_id'))->unique();
        $authors = $writerIds->isEmpty()
            ? collect()
            : User::query()->whereIn('id', $writerIds)->get()->keyBy('id');

        $reviews = $reviews->map(fn (Review $review) => [
            'type' => 'review',
            'at' => $review->created_at,
            'item' => $review->setRelation('user', $authors->get($review->user_id)),
        ]);

        $lists = $lists->map(fn (MovieList $list) => [
            'type' => 'list',
            'at' => $list->created_at,
            'item' => $list->setRelation('user', $authors->get($list->user_id)),
        ]);

        $activities = $reviews->concat($lists)->sortByDesc('at')->values();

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
