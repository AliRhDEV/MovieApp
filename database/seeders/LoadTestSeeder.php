<?php

namespace Database\Seeders;

use App\Models\DiscussionMessage;
use App\Models\DiscussionRoom;
use App\Models\Movie;
use App\Models\MovieNight;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Run manually on a disposable database: php artisan db:seed --class=LoadTestSeeder */
class LoadTestSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing', 'staging')) {
            $this->command?->warn('Load test data is only available outside production.');

            return;
        }

        $role = Role::where('name', 'user')->firstOrFail();
        $movies = Movie::orderBy('id')->limit(20)->pluck('id')->all();
        if (count($movies) < 5) {
            $this->command?->warn('Seed Sprint 2 demo movies before loading test data.');

            return;
        }

        // Old SQLite builds cap one INSERT at 999 parameters.
        $batchSize = DB::getDriverName() === 'sqlite' ? 50 : 500;
        for ($start = 1; $start <= 1000; $start += $batchSize) {
            $rows = [];
            for ($number = $start; $number < min($start + $batchSize, 1001); $number++) {
                $email = sprintf('load-user-%04d@example.test', $number);
                $rows[] = User::factory()->make([
                    'email' => $email,
                    'name' => sprintf('Load User %04d', $number),
                    'role_id' => $role->id,
                ])->getAttributes() + ['created_at' => now(), 'updated_at' => now()];
            }
            DB::table('users')->insertOrIgnore($rows);
        }
        $users = User::where('email', 'like', 'load-user-%@example.test')->orderBy('email')->pluck('id')->all();
        if (count($users) !== 1000) {
            throw new \RuntimeException('Expected 1,000 load users before creating dependent records.');
        }

        $existingNights = MovieNight::where('title', 'like', 'Load Night %')->pluck('title')->flip();
        for ($start = 0; $start < 300; $start += $batchSize) {
            $rows = [];
            for ($number = $start; $number < min($start + $batchSize, 300); $number++) {
                $title = sprintf('Load Night %04d', $number + 1);
                if ($existingNights->has($title)) {
                    continue;
                }
                $rows[] = MovieNight::factory()->make([
                    'title' => $title,
                    'host_user_id' => $users[$number % 1000],
                ])->getAttributes() + ['created_at' => now(), 'updated_at' => now()];
            }
            if ($rows) {
                DB::table('movie_nights')->insert($rows);
            }
        }

        // Five different movies per user respect reviews' unique(user_id, movie_id).
        for ($start = 0; $start < 5000; $start += $batchSize) {
            if (DB::table('reviews')->where('body', sprintf('[load %05d]', $start))->exists()) {
                continue;
            }
            $rows = [];
            for ($number = $start; $number < min($start + $batchSize, 5000); $number++) {
                $rows[] = Review::factory()->make([
                    'user_id' => $users[$number % 1000],
                    'movie_id' => $movies[intdiv($number, 1000)],
                    'body' => sprintf('[load %05d]', $number),
                ])->getAttributes() + ['created_at' => now(), 'updated_at' => now()];
            }
            DB::table('reviews')->insertOrIgnore($rows);
        }

        $room = DiscussionRoom::firstOrCreate(['name' => 'Load Test Room'], ['created_by' => $users[0], 'is_public' => true]);
        for ($start = 0; $start < 10000; $start += $batchSize) {
            if (DB::table('discussion_messages')->where('body', sprintf('[load %05d]', $start))->exists()) {
                continue;
            }
            $rows = [];
            for ($number = $start; $number < min($start + $batchSize, 10000); $number++) {
                $rows[] = DiscussionMessage::factory()->make([
                    'discussion_room_id' => $room->id,
                    'user_id' => $users[$number % 1000],
                    'body' => sprintf('[load %05d]', $number),
                ])->getAttributes() + ['created_at' => now(), 'updated_at' => now()];
            }
            DB::table('discussion_messages')->insertOrIgnore($rows);
        }
        $room->update(['last_message_at' => $room->messages()->max('created_at')]);
    }
}
