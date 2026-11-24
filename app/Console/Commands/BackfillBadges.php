<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\BadgeService;
use Database\Seeders\BadgeSeeder;
use Illuminate\Console\Command;

class BackfillBadges extends Command
{
    protected $signature = 'badges:backfill';

    protected $description = 'Award badges for existing activity without sending notifications';

    public function handle(BadgeService $badges): int
    {
        app(BadgeSeeder::class)->run();
        $count = 0;
        foreach (User::query()->cursor() as $user) {
            $badges->backfill($user);
            $count++;
        }
        $this->info("Checked {$count} members.");

        return self::SUCCESS;
    }
}
