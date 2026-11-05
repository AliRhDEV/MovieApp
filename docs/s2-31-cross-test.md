# S2-31: Cross-test Ali's features and CI

This task checks how S2-18, S2-19, S2-23, S2-24, S2-28, S2-29, S2-35 and S2-39 work together. The automated tests are in `tests/Feature/Sprint2AliCrossFeatureTest.php`. They use in-memory SQLite and fake HTTP requests, so no TMDB key or live API is required.

## Automated journeys

| Journey | Features covered | Expected result |
| --- | --- | --- |
| Create review, follow author, moderate and restore review, then unfollow | S2-23, S2-24, S2-28, S2-35 | Public profile and feed show the review and public list; hiding removes only the review; restoring shows it again; unfollowing removes the author's activity from the feed. A regular member cannot moderate. |
| Edit local movie, move it from watchlist to history, then delete it | S2-18, S2-19, S2-29, S2-35 | Updated title appears in watchlist, history and feed; deletion removes the history and review activity. A regular member cannot edit the movie. |

Run in the project root:

```bash
php artisan test --filter=Sprint2AliCrossFeatureTest
php artisan test
```

Do not run `migrate:fresh` against the working MySQL database: it deletes all tables. The tests use the in-memory SQLite configuration in `phpunit.xml`.

## Manual cross-check and release evidence

1. With two regular accounts, have one create a review and a public list. Follow that account with the other user; verify both appear on the public profile and feed.
2. With an admin account, hide that review; refresh the other user's profile and feed. Verify that only the review disappears. Restore it and verify that it reappears. Unfollow and verify that the feed no longer contains that author's activity.
3. With a movie already on a member's watchlist, edit its title as admin; check the watchlist and feed. Mark it watched, check the history, then delete that local movie as admin and check that the related history and review activity disappear.
4. Open the Azure pull request for this branch into `dev`; confirm the build validation policy ran, PHPUnit passed and the SQLite migration plus seed step passed. The YAML has `pr: none` because Azure Repos PR builds depend on the `dev` branch's build validation policy. Record the PR/build link and any failures on S2-31.

## Finding to log against S2-18

The current `routes/web.php` has watchlist view, remove and mark-watched routes, but no route or controller action to add a movie. The movie detail view displays `Watchlist button coming soon` unless `movies.partials.watchlist-button` exists. The automated journey starts with a watchlist record to exercise the available flow; it does **not** verify adding a movie through the UI. Log/fix that missing path as a separate S2-18 bug before claiming the add-to-watchlist acceptance criterion is met.

## Status

The checks above are ready to run. Attach the local test output and Azure PR build result to the S2-31 work item; manual browser checks and branch-policy verification require the running application and Azure project.
