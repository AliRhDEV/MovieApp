<?php

namespace Database\Seeders\Showcase;

use App\Models\AiRequest;
use App\Models\Badge;
use App\Models\Movie;
use App\Models\MovieReviewSummary;
use App\Models\Review;
use App\Models\User;
use App\Notifications\BadgeEarnedNotification;
use App\Services\BadgeService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Earned badges, AI review summaries and the AI usage log shown on the admin dashboard. */
class ExtrasSeeder extends ShowcaseStep
{
    /**
     * Summaries written the way the AI card shows them: TMDB id => [summary, liked, disliked].
     * A card is only stored when the movie has enough written reviews, like the real service.
     */
    private const SUMMARIES = [
        157336 => ['Members love Interstellar as a love story disguised as science fiction, with special praise for the score and the docking scene. A few found the "love as a dimension" idea hard to accept.',
            ['Hans Zimmer\'s organ score', 'The docking and Miller planet scenes', 'The father-daughter story'], ['The love-transcends-time idea felt cheesy to some']],
        313369 => ['La La Land divides the community less on quality than on its ending. Most praise the colours, the music and the epilogue; some wanted a happier ending or more action.',
            ['Colours and long takes', 'The music and City of Stars', 'The epilogue'], ['The bittersweet ending', 'Simplified jazz debates']],
        13 => ['A comfort film for many members, carried by Tom Hanks and used in classrooms to talk about history. A minority finds it long and overly sweet.',
            ['Tom Hanks\'s performance', 'A warm, rewatchable story', 'A good way to discuss history'], ['Long running time', 'Too sentimental for some']],
        807 => ['Reviewers call Se7en grim, rainy and relentless, and many name it Fincher\'s best. The ending is described as one of the darkest in mainstream cinema.',
            ['The atmosphere', 'The unforgettable ending', 'Smart plotting'], ['Very bleak tone']],
        546554 => ['A fun modern whodunit with a strong cast. Members enjoyed guessing and recommend it for group movie nights, though one found the ending a little predictable.',
            ['Daniel Craig\'s detective', 'A great ensemble cast', 'Perfect for group nights'], ['Ending slightly predictable']],
        335984 => ['Members describe Blade Runner 2049 as visually breathtaking, with many screenshots taken along the way. It is slow, but most say it earns every minute.',
            ['Roger Deakins\'s photography', 'The orange Las Vegas scenes', 'A sequel that deepens the original'], ['Slow pacing']],
        299534 => ['Marvel fans call Endgame a rewarding finale with huge crowd-pleasing moments. Others found it too long and confusing about its time travel rules.',
            ['The portals scene', 'An emotional finale after eleven years'], ['Too long', 'Confusing time travel rules']],
        637 => ['Reviewers say Life Is Beautiful is funny for an hour and then heartbreaking, with Benigni balancing both tones without feeling fake. Several watch it every year.',
            ['Benigni\'s balance of comedy and tragedy', 'Emotional impact'], []],
        389 => ['Twelve men in one room create more tension than most thrillers. Members praise Lumet\'s direction and recommend it for debates and classrooms.',
            ['Tension without special effects', 'Lumet\'s lens choices', 'Great for discussions'], []],
        120467 => ['Members call The Grand Budapest Hotel charming and precise, with every shot "like a pastry box". One reviewer found it emotionally a little distant.',
            ['Symmetry and colours', 'Ralph Fiennes\'s comedy'], ['A bit emotionally distant']],
        530915 => ['1917 is praised for its one-shot style that puts viewers in the trench, and for the lighting of the burning town at night.',
            ['The one-shot technique', 'The night scene lighting', 'Strong reaction from students'], []],
        429 => ['A favourite western of the community: Leone turns a long film into an opera, and Morricone\'s music makes the final stand-off perfect.',
            ['The final three-way stand-off', 'Morricone\'s score', 'Eli Wallach as Tuco'], []],
        372058 => ['Your Name is described as a romantic body-swap story that turns into something much bigger, with a memorable soundtrack and a clever twist.',
            ['The soundtrack', 'The twist in the middle', 'Emotional ending'], []],
    ];

    public function run(): void
    {
        $members = $this->members();

        $this->seedBadges($members);
        $this->seedSummaries();
        $this->seedAiUsage($members);
    }

    /** Award every badge each member has earned, dated a little after their activity. */
    private function seedBadges(Collection $members): void
    {
        $badges = app(BadgeService::class);
        $random = $this->random('badges');
        $recent = ['karim' => ['popular_25', 'talker'], 'lea' => ['curator'], 'sofia' => ['curator']];

        foreach ($members as $key => $user) {
            $before = DB::table('user_badges')->where('user_id', $user->id)->pluck('badge_id');
            $badges->backfill($user);

            $new = DB::table('user_badges')->where('user_id', $user->id)->whereNotIn('badge_id', $before)->get();

            foreach ($new as $row) {
                $badge = Badge::find($row->badge_id);
                $isRecent = in_array($badge->key, $recent[$key] ?? [], true);
                $awardedAt = $isRecent
                    ? $this->daysAgo($random->getInt(1, 5))
                    : $user->created_at->copy()->addDays($random->getInt(3, max(4, (int) $user->created_at->diffInDays(now()) - 1)));

                DB::table('user_badges')->where('id', $row->id)->update(['awarded_at' => $awardedAt->min(now())]);

                if ($isRecent) {
                    $this->notifyAt($user, new BadgeEarnedNotification($badge), $awardedAt);
                }
            }
        }
    }

    private function seedSummaries(): void
    {
        $minimum = (int) config('ai.summaries.min_reviews', 3);
        $movies = Movie::whereIn('tmdb_id', array_keys(self::SUMMARIES))->get();

        foreach ($movies as $movie) {
            $reviews = $this->summaryReviews($movie);

            if ($reviews->count() < $minimum) {
                continue;
            }

            [$summary, $liked, $disliked] = self::SUMMARIES[$movie->tmdb_id];

            MovieReviewSummary::updateOrCreate(['movie_id' => $movie->id], [
                'summary' => $summary,
                'liked' => $liked,
                'disliked' => $disliked,
                'review_count' => $reviews->count(),
                // Same fingerprint as ReviewSummaryService, so the card is not seen as out of date.
                'reviews_hash' => hash('sha256', $reviews->map(fn (Review $review) => $review->id.':'.$review->updated_at?->timestamp)->sort()->implode(',')),
                'is_stale' => false,
            ]);
        }
    }

    /** The reviews the summary service would read for this movie (ReviewSummaryService::reviews). */
    private function summaryReviews(Movie $movie): Collection
    {
        return Review::query()
            ->where('movie_id', $movie->id)
            ->where('is_hidden', false)
            ->whereNotNull('body')
            ->where('body', '!=', '')
            ->whereHas('user', fn ($users) => $users->where('is_profile_public', true)->where('is_blocked', false))
            ->withCount('likes')
            ->orderByDesc('likes_count')
            ->latest()
            ->limit((int) config('ai.summaries.max_reviews', 30))
            ->get();
    }

    /** Two weeks of assistant and summary calls, mostly successful, for the admin dashboard. */
    private function seedAiUsage(Collection $members): void
    {
        if (AiRequest::exists()) {
            return; // keep real usage, and do not add the log twice
        }

        $random = $this->random('ai');
        $users = $members->reject(fn (User $user) => $user->is_blocked || $user->preferences_completed_at === null)->values();

        for ($i = 0; $i < 70; $i++) {
            $type = ['assistant_parse', 'assistant_parse', 'assistant_explain', 'assistant_more', 'review_summary'][$random->getInt(0, 4)];
            $roll = $random->getInt(1, 100);
            $status = match (true) {
                $roll <= 86 => 'ok',
                $roll <= 92 => 'invalid_output',
                $roll <= 97 => 'provider_error',
                default => 'limited',
            };
            $at = $this->daysAgo($random->getInt(0, 14 * 24 * 60) / (24 * 60));

            AiRequest::forceCreate([
                'user_id' => $type === 'review_summary' ? null : $users[$random->getInt(0, $users->count() - 1)]->id,
                'type' => $type,
                'input_tokens' => $status === 'limited' ? 0 : $random->getInt($type === 'review_summary' ? 900 : 250, $type === 'review_summary' ? 3200 : 900),
                'output_tokens' => $status === 'ok' ? $random->getInt(60, 420) : 0,
                'duration_ms' => $status === 'limited' ? 0 : $random->getInt(650, 4800),
                'status' => $status,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }
    }
}
