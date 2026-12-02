<?php

namespace Database\Seeders\Showcase;

use App\Models\DiscussionMessage;
use App\Models\DiscussionRoom;
use App\Notifications\DiscussionMessageNotification;

/** Discussion rooms with conversations, private group rooms, a closed room and a hidden spam message. */
class DiscussionSeeder extends ShowcaseStep
{
    public function run(): void
    {
        $members = $this->members();
        $movies = $this->movies();
        $admin = $members['rita'];
        $random = $this->random('discussions');
        $rooms = $this->data('discussions');

        foreach ($rooms as $index => $data) {
            if (DiscussionRoom::where('name', $data['name'])->exists()) {
                continue; // already seeded
            }

            $creator = $members[$data['creator']];

            // Rooms start between 40 days and a few hours ago; later rooms in the file are more recent.
            $startedAt = $this->daysAgo(40 - $index * 3.5 + $random->getInt(0, 2));

            $room = DiscussionRoom::forceCreate([
                'created_by' => $creator->id,
                'movie_id' => $data['movie'] ? $movies[$data['movie']]->id : null,
                'name' => $data['name'],
                'is_public' => $data['public'],
                'created_at' => $startedAt,
                'updated_at' => $startedAt,
            ]);

            // Members: the listed ones for private rooms, everyone who posted for public ones.
            $memberKeys = collect($data['members'] ?? [])
                ->concat(array_column($data['messages'], 0))
                ->prepend($data['creator'])
                ->unique();

            foreach ($memberKeys as $key) {
                $room->members()->attach($members[$key]->id, ['created_at' => $startedAt, 'updated_at' => $startedAt]);
            }

            $postedAt = $startedAt->copy();
            $message = null;

            foreach ($data['messages'] as $position => [$authorKey, $body]) {
                // Replies come minutes or hours apart, never in the future.
                $postedAt = $postedAt->copy()->addMinutes($position === 0 ? 0 : $random->getInt(4, 9 * 60))->min(now()->subMinutes(5));
                $hidden = in_array($position, $data['hidden'] ?? [], true);

                $message = DiscussionMessage::forceCreate([
                    'discussion_room_id' => $room->id,
                    'user_id' => $members[$authorKey]->id,
                    'body' => $body,
                    'is_hidden' => $hidden,
                    'hidden_by' => $hidden ? $admin->id : null,
                    'hidden_at' => $hidden ? $postedAt->copy()->addMinutes(40)->min(now()) : null,
                    'created_at' => $postedAt,
                    'updated_at' => $postedAt,
                ]);
            }

            $closed = $data['closed'] ?? false;

            $room->forceFill([
                'last_message_at' => $postedAt,
                'closed_at' => $closed ? $postedAt->copy()->addMinutes(10)->min(now()) : null,
                'closed_by' => $closed ? $admin->id : null,
                'updated_at' => $postedAt,
            ])->save();

            // Members of private rooms were told about the last message.
            if (! $data['public'] && $message) {
                foreach ($memberKeys as $key) {
                    if ($members[$key]->id !== $message->user_id) {
                        $this->notifyAt($members[$key], new DiscussionMessageNotification($room, $message), $postedAt, $postedAt->lt(now()->subDays(2)));
                    }
                }
            }
        }
    }
}
