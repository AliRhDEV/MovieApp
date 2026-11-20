# Sprint 3 performance measurements

S3-06 introduces six indexes and a manual load dataset. Performance numbers must be measured in an environment with PHP, SQLite or MySQL 8 and the Sprint 3 pages available; they cannot be inferred from schema or factory code. Record server response time and query count before/after the indexes on the same dataset and host.

## Prepare a disposable local database

Do **not** use `migrate:fresh` on a working database. On a separate database, run:

```bash
php artisan migrate --seed
php artisan db:seed --class=LoadTestSeeder
```

The manual seeder targets 1,000 load users, 5,000 reviews, 300 movie nights and 10,000 messages. It is never called by `DatabaseSeeder`, and skips production.

## Measure

Use the same warmed database and representative authenticated user for each pass. Time server request handling with Laravel Debugbar or middleware wrapping `$next($request)` in `hrtime(true)`. Count SQL queries with `DB::listen()` in the request. Repeat each page five times, excluding the first warm-up, and record the median. Use the same database snapshot for both passes: apply and remove only the six S3-06 indexes in the disposable benchmark database (do not roll back the migration when comparing if it would drop columns used by the pages). Record MySQL 8 and SQLite results separately.

| Page | Before indexes ms / queries | After indexes ms / queries | Target | Notes / linked bug |
| --- | --- | --- | --- | --- |
| `/feed` | Pending measurement | Pending measurement | <300 ms, ≤15 queries | |
| `/movies/{id}` (reviews) | Pending measurement | Pending measurement | <300 ms, ≤15 queries | |
| `/movie-nights` | Waiting for S3-02 | Waiting for S3-02 | <300 ms, ≤15 queries | |
| `/admin/dashboard` | Pending measurement | Pending measurement | <300 ms, ≤15 queries | |
| `/notifications` | Pending measurement | Pending measurement | <300 ms, ≤15 queries | |

Log an issue with endpoint, elapsed time, query count and reproducible steps for any target miss or N+1 query owned by another ticket. Rerun measurements after those features merge.
