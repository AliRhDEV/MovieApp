<?php

namespace App\Console\Commands;

use App\Services\MovieApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ClearTmdbCache extends Command
{
    protected $signature = 'tmdb:cache-clear';

    protected $description = 'Remove every cached TMDB response, including stale fallbacks (S3-40)';

    public function handle(): int
    {
        if (MovieApiService::usesTaggableStore()) {
            Cache::tags(['tmdb'])->flush();
            $this->info('Cleared the TMDB cache.');

            return self::SUCCESS;
        }

        $registry = Cache::get(MovieApiService::registryKey(), []);

        foreach ($registry as $key) {
            Cache::forget($key);
        }

        Cache::forget(MovieApiService::registryKey());

        $this->info('Cleared '.count($registry).' cached TMDB entries.');

        return self::SUCCESS;
    }
}
