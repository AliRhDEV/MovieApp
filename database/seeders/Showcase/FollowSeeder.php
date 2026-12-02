<?php

namespace Database\Seeders\Showcase;

use App\Notifications\NewFollowerNotification;
use Illuminate\Support\Facades\DB;

/**
 * Who follows whom. Members follow the people in their taste circles, almost everyone
 * follows Karim (enough for the Influencer badge) and Elias, the newest member, follows
 * nobody yet so his feed shows the empty state and the follow suggestions.
 */
class FollowSeeder extends ShowcaseStep
{
    /** Groups of members with the same taste; everyone in a circle follows the others. */
    private const CIRCLES = [
        ['karim', 'lucas', 'ines', 'nadim', 'daniel', 'sami', 'jad'],
        ['lea', 'chloe', 'rami', 'yara', 'hana', 'julia', 'sami', 'zeina'],
        ['sofia', 'hana', 'nour', 'julia', 'adam', 'yara'],
        ['omar', 'youssef', 'thomas', 'emma', 'clara', 'mateo', 'aisha', 'priya'],
        ['maya', 'aisha', 'lucas', 'priya', 'rita'],
    ];

    /** A few extra one-way follows across circles. */
    private const EXTRA = [
        ['lea', 'sofia'], ['lea', 'omar'], ['chloe', 'sofia'], ['marc', 'ines'], ['marc', 'lucas'],
        ['zeina', 'lea'], ['adam', 'daniel'], ['adam', 'jad'], ['priya', 'lea'], ['rita', 'lea'],
        ['rita', 'sofia'], ['rita', 'omar'], ['thomas', 'karim'], ['mateo', 'nadim'], ['nadim', 'lea'],
        ['victor', 'lea'], ['victor', 'daniel'], ['victor', 'jad'], ['daniel', 'maya'], ['emma', 'lea'],
    ];

    /** Members who do not follow Karim: the newest member, the spammer and the two quiet ones. */
    private const NOT_FOLLOWING_KARIM = ['karim', 'elias', 'victor', 'zeina', 'marc'];

    public function run(): void
    {
        $members = $this->members();
        $random = $this->random('follows');
        $pairs = [];

        foreach (self::CIRCLES as $circle) {
            foreach ($circle as $follower) {
                foreach ($circle as $following) {
                    $pairs[] = [$follower, $following];
                }
            }
        }

        foreach ($members->keys()->diff(self::NOT_FOLLOWING_KARIM) as $follower) {
            $pairs[] = [$follower, 'karim'];
        }

        $pairs = collect([...$pairs, ...self::EXTRA])
            ->reject(fn (array $pair) => $pair[0] === $pair[1])
            ->unique(fn (array $pair) => $pair[0].'>'.$pair[1])
            ->values();

        foreach ($pairs as [$followerKey, $followingKey]) {
            $follower = $members[$followerKey];
            $following = $members[$followingKey];

            // A follow can only happen after both members joined.
            $earliest = max($follower->created_at, $following->created_at);
            $at = $earliest->copy()->addMinutes($random->getInt(60, max(61, (int) $earliest->diffInMinutes(now()) - 60)));

            $inserted = DB::table('user_follows')->insertOrIgnore([
                'follower_id' => $follower->id,
                'following_id' => $following->id,
                'created_at' => $at,
                'updated_at' => $at,
            ]);

            // The bell keeps the follows of the last month; older ones are already read.
            if ($inserted && $at->gt(now()->subDays(30))) {
                $this->notifyAt($following, new NewFollowerNotification($follower), $at, $at->lt(now()->subDays(4)));
            }
        }
    }
}
