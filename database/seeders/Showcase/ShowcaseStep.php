<?php

namespace Database\Seeders\Showcase;

use App\Models\Movie;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Shared helpers for the showcase seeders: the data files, the seeded members and movies,
 * a repeatable random generator and notifications with a chosen date.
 */
abstract class ShowcaseStep extends Seeder
{
    /** @var array<string, array> */
    private static array $data = [];

    /** One of the files in ./data, read once per run. */
    protected function data(string $name): array
    {
        return self::$data[$name] ??= require __DIR__."/data/{$name}.php";
    }

    /** Showcase members keyed by their short key ("karim", "lea", ...). */
    protected function members(): Collection
    {
        $emails = collect($this->data('users'))->map(fn (array $member) => $member['email']);
        $users = User::whereIn('email', $emails->values())->get()->keyBy('email');

        return $emails->map(fn (string $email) => $users->get($email))->filter();
    }

    /** Catalogue movies keyed by TMDB id. */
    protected function movies(): Collection
    {
        return Movie::whereIn('tmdb_id', array_keys($this->data('movies')))->get()->keyBy('tmdb_id');
    }

    /** The same "random" choices on every run, so the demo looks the same for everyone. */
    protected function random(string $salt): Randomizer
    {
        return new Randomizer(new Mt19937(crc32('cinemate-showcase-'.$salt)));
    }

    /** A moment in the past, a number of days (plus some hours) before now. */
    protected function daysAgo(float $days): CarbonInterface
    {
        return now()->subMinutes((int) round($days * 24 * 60))->startOfMinute();
    }

    /**
     * Store a database notification with a chosen date, the same row Laravel's database
     * channel would write, so the bell shows a realistic history instead of "just now".
     */
    protected function notifyAt(User $user, Notification $notification, CarbonInterface $at, bool $read = false): void
    {
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => method_exists($notification, 'databaseType')
                ? $notification->databaseType($user)
                : get_class($notification),
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'data' => json_encode($notification->toArray($user), JSON_UNESCAPED_UNICODE),
            'read_at' => $read ? $at->copy()->addHours(3) : null,
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }
}
