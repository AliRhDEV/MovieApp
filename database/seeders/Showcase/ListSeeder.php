<?php

namespace Database\Seeders\Showcase;

use App\Models\MovieList;
use App\Models\MovieListItem;
use App\Notifications\ListCollaborationInvited;
use Illuminate\Support\Facades\DB;

/** Custom lists, their movies and shared editors. */
class ListSeeder extends ShowcaseStep
{
    public function run(): void
    {
        $members = $this->members();
        $movies = $this->movies();
        $random = $this->random('lists');

        foreach ($this->data('lists') as $data) {
            $owner = $members[$data['owner']];

            $list = MovieList::where('user_id', $owner->id)->where('title', $data['title'])->first();

            if (! $list) {
                // Spread over the owner's time on the site, so the feed shows lists of different ages.
                $createdAt = $owner->created_at->copy()
                    ->addMinutes($random->getInt(60, max(61, (int) $owner->created_at->diffInMinutes(now()->subHours(3)))));

                $list = MovieList::forceCreate([
                    'user_id' => $owner->id,
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'is_public' => $data['public'],
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }

            $editors = collect($data['collaborators'] ?? [])->map(fn (string $key) => $members[$key]);

            foreach ($editors as $editor) {
                // Only people connected by a follow can be invited (ListCollaborationService).
                DB::table('user_follows')->insertOrIgnore([
                    'follower_id' => $editor->id, 'following_id' => $owner->id,
                    'created_at' => $list->created_at, 'updated_at' => $list->created_at,
                ]);

                if (! $list->collaborators()->whereKey($editor->id)->exists()) {
                    $invitedAt = $list->created_at->copy()->addHours($random->getInt(2, 48))->min(now()->subMinutes(30));
                    $list->collaborators()->attach($editor->id, ['created_at' => $invitedAt, 'updated_at' => $invitedAt]);
                    $this->notifyAt($editor, new ListCollaborationInvited($list), $invitedAt, $invitedAt->lt(now()->subDays(5)));
                }
            }

            // Shared lists get movies from the owner and the editors, one after another.
            $adders = collect([$owner])->concat($editors)->values();
            $addedAt = $list->created_at->copy();

            foreach ($data['movies'] as $position => $tmdbId) {
                $movie = $movies[$tmdbId];
                $addedAt = $addedAt->copy()->addMinutes($random->getInt(2, 3 * 24 * 60))->min(now()->subMinutes(5));

                if (! $list->items()->where('movie_id', $movie->id)->exists()) {
                    MovieListItem::forceCreate([
                        'movie_list_id' => $list->id,
                        'movie_id' => $movie->id,
                        'added_by' => $adders[$position % $adders->count()]->id,
                        'created_at' => $addedAt,
                        'updated_at' => $addedAt,
                    ]);
                }
            }
        }
    }
}
