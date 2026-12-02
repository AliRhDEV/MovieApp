<?php

namespace Database\Seeders;

use Database\Seeders\Showcase\ActivitySeeder;
use Database\Seeders\Showcase\CatalogSeeder;
use Database\Seeders\Showcase\DiscussionSeeder;
use Database\Seeders\Showcase\ExtrasSeeder;
use Database\Seeders\Showcase\FollowSeeder;
use Database\Seeders\Showcase\ListSeeder;
use Database\Seeders\Showcase\MemberSeeder;
use Database\Seeders\Showcase\MovieNightSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * A complete, realistic demo of the whole site: 30 members with real-sounding names and
 * bios, 68 real movies with posters and credits, follows, a busy feed, reviews and likes,
 * watch history, watchlists, shared lists, movie nights, discussions, badges, notifications
 * and AI summaries. Every member signs in with the password "password".
 *
 *     php artisan db:seed --class=ShowcaseSeeder
 *
 * It can run again without duplicating anything, and it does nothing in production.
 */
class ShowcaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (! app()->environment('local', 'testing', 'staging')) {
            $this->command?->warn('The showcase data is only for local, testing and staging databases.');

            return;
        }

        $this->call([RoleSeeder::class, BadgeSeeder::class]);

        // All or nothing: a failure halfway leaves the database as it was.
        DB::transaction(fn () => $this->call([
            CatalogSeeder::class,
            MemberSeeder::class,
            FollowSeeder::class,
            ActivitySeeder::class,
            ListSeeder::class,
            MovieNightSeeder::class,
            DiscussionSeeder::class,
            ExtrasSeeder::class,
        ]));
    }
}
