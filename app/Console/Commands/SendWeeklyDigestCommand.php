<?php

namespace App\Console\Commands;

use App\Jobs\SendWeeklyDigest;
use App\Models\User;
use Illuminate\Console\Command;

class SendWeeklyDigestCommand extends Command
{
    protected $signature = 'digest:send {--user= : Only this member id}';

    protected $description = 'Queue the weekly email digest for subscribed members';

    public function handle(): int
    {
        $query = User::query()->dueForDigest();
        $userId = $this->option('user');

        if ($userId !== null) {
            // A manual run for one member follows the same opt-in rules (BR-1).
            $query->whereKey((int) $userId);
        }

        $count = 0;

        foreach ($query->select('id')->lazyById() as $user) {
            SendWeeklyDigest::dispatch($user->id);
            $count++;
        }

        $this->info("Queued {$count} weekly digests.");

        return self::SUCCESS;
    }
}
