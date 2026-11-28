# Testing and code coverage (S4-14)

## Test suites

| Suite | Where | What it checks | How to run |
|---|---|---|---|
| Unit | `tests/Unit` | Pure logic: scores, sentiment, heatmap, year stats, calendar files, translation keys | `php artisan test --testsuite=Unit` |
| Feature | `tests/Feature` | Routes, controllers, policies, services and jobs against an in-memory SQLite database, with TMDB faked by `Http::fake()` | `php artisan test --testsuite=Feature` |
| Cross-tests | `tests/Feature/Sprint*CrossFeatureTest.php` | One teammate testing another's sprint work end to end (the 2 «incomplete» tests are open defects, see `docs/s3-05-cross-test.md`) | `php artisan test --filter=CrossFeature` |
| E2E (browser) | `e2e/*.spec.ts` | The five main journeys in a real Chromium with Playwright | `npm run e2e` (see the README section «End-to-end browser tests») |

Rules for new tests: in-memory SQLite (`RefreshDatabase`), `Http::fake()` for every outside call,
no real secrets, and never delete or skip a test to raise the coverage number.

## Coverage in the pipeline

Every pipeline run measures which lines of `app/` the PHPUnit tests execute (PCOV):

- **Code Coverage tab** of the run: total line coverage and a page per class.
- **`coverage-html` artifact**: the full PHPUnit HTML report (download and open `index.html`).
- **Gate**: `php artisan test --coverage --min=$(COVERAGE_MIN)` fails the build when line coverage
  of `app/` is under `COVERAGE_MIN` (set in `azure-pipelines.yml`, currently **90 %**). The failure
  message names the reached percentage. Raise the gate when coverage goes up; never lower it.

`app/Providers` is left out of the count (container wiring, not behaviour). Blade views are not
measured.

## Coverage locally

You need a coverage driver. PCOV is the fastest.

**Linux / macOS / Docker**

```bash
pecl install pcov            # once
php artisan test --coverage --min=90
php artisan test --coverage-html=build/coverage-html   # then open build/coverage-html/index.html
```

**Windows (XAMPP)**

1. Download the PCOV DLL that matches your PHP (`php -v`: version, «ZTS» or «NTS», x64) from
   <https://pecl.php.net/package/pcov> and copy `php_pcov.dll` to `C:\xampp\php\ext`.
2. Add `extension=pcov` to `C:\xampp\php\php.ini`, then check with `php -m | findstr pcov`.
3. Run `php artisan test --coverage --min=90`.

If you already have Xdebug instead, skip PCOV and run with
`set XDEBUG_MODE=coverage` (cmd) or `$env:XDEBUG_MODE="coverage"` (PowerShell) before the command.

## Numbers (line coverage of `app/`)

First measurement, build 105 (before the new tests): **94.7 %** (3,721 of 3,929 lines, 713 tests).

| Area | Classes | Lines covered | Coverage |
|---|---:|---:|---:|
| Http/Controllers | 44 | 1,874 / 1,961 | 95.6 % |
| Services | 21 | 1,237 / 1,286 | 96.2 % |
| Models | 22 | 144 / 171 | 84.2 % |
| Notifications | 10 | 68 / 105 | 64.8 % |
| Http/Requests | 17 | 122 / 123 | 99.2 % |
| Listeners | 8 | 71 / 75 | 94.7 % |
| Http/Middleware | 5 | 68 / 69 | 98.6 % |
| Policies | 4 | 47 / 48 | 97.9 % |
| Console, Events, Exceptions, Jobs, Mail, Observers, Support, View | 25 | 90 / 91 | 98.9 % |

### The weakest classes and what was added

| Class | Before | Missing | New tests |
|---|---:|---|---|
| Models/Badge | 0 % | `users()` with the award date | `ModelRelationshipsTest` |
| Models/Genre | 0 % | `movies()`, `preferredByUsers()` | `ModelRelationshipsTest` |
| Models/Person | 0 % | `credits()`, `movies()`, `preferredByUsers()` | `ModelRelationshipsTest` |
| Notifications/MovieNightResponse | 15.4 % | the stored payload, responder without an account | `NotificationPayloadTest` |
| Notifications/ListCollaborationInvited | 18.2 % | the stored payload | `NotificationPayloadTest` |
| Notifications/MovieNightVotingOpened | 18.2 % | the payload, the `#vote` link, no closing time | `NotificationPayloadTest` |
| Notifications/MovieNightCancelledNotification | 20.0 % | the stored payload | `NotificationPayloadTest` |
| Models/CalendarSyncEvent | 25.0 % | `user()`, `movie()`, `movieNight()` | `ModelRelationshipsTest` |
| Models/Movie | 61.9 % | history, people, candidates, nights, rooms, calendar events | `ModelRelationshipsTest` |
| Models/MovieListItem | 66.7 % | `adder()`, also after the account is deleted | `ModelRelationshipsTest` |
| Listeners/SendMovieNightInvitationNotification | 75.0 % | invitee without an account, blocked, self-invite | `NotificationPayloadTest` |
| Models/MovieNightCandidate | 75.0 % | `votes()` | `ModelRelationshipsTest` |

The notification payloads were never built before because the feature tests use
`Notification::fake()`; the new tests call `toArray()` directly and compare the whole payload.

After the new tests (build 106, 731 tests): **96.2 %** (3,780 of 3,929 lines). The gate is set to 90 %.
