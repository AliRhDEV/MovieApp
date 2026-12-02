<?php

namespace App\Services;

use App\Models\MovieList;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The reviews and public lists of the members someone follows, newest first.
 * Used by the feed page and by the API's /me/feed (S4-06), so both apply the same
 * privacy rules: blocked members, private profiles, hidden activity and hidden reviews
 * never show up.
 */
class ActivityFeedService
{
    /** How many recent reviews and lists are looked at before they are merged. */
    private const SOURCE_LIMIT = 50;

    /**
     * @return array{following_count: int, activities: Collection<int, array{type: string, at: mixed, item: Review|MovieList}>}
     */
    public function for(User $viewer): array
    {
        // Everyone the viewer follows, read once: the count for the empty state and the
        // privacy flags that decide whose activity may be shown.
        $following = $viewer->following()
            ->toBase()
            ->get(['users.id', 'users.is_blocked', 'users.is_profile_public', 'users.show_activity']);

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
            ->withCount(['likes', 'comments'])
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

        return [
            'following_count' => $following->count(),
            'activities' => $reviews->concat($lists)->sortByDesc('at')->values(),
        ];
    }
}
