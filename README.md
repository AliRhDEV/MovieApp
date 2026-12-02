# Movie Discovery Web Application

## Authentication and Roles

Authentication uses Laravel sessions and Blade forms.

### Features

- Registration with name, unique email and confirmed password.
- Passwords require at least 8 characters and are automatically hashed.
- New registrations always receive the user role.
- Admins are redirected to /admin/dashboard after login.
- Regular users are redirected to /movies after login.
- Movie search and details pages require authentication.
- Admin routes return HTTP 403 for non-admin users.
- Guests accessing protected pages are redirected to /login.
- Logout clears the session and redirects to /login.
- Login and registration POST routes allow six submissions per minute per IP.

## Sprint 2 Database

The Sprint 2 migration adds review likes, database notifications, a blocked-user
flag, social login fields, review visibility, and a watched date for watchlist
items. Models contain the matching relationships. The existing unique rules
prevent duplicate reviews, watchlist entries, list items, follows and likes.

The project uses `user_follows` for follows and `movie_list_items` for list
entries. These names differ from the shorter names in the Sprint 2 backlog.

### Sprint 2 ERD

![Sprint 2 database ERD](docs/erd-sprint2.png)

The image shows the 25 application tables and their relationships. Its editable
relationship source and notes are in `docs/erd-sprint2.md`. Repeated boxes in
the image refer to the same table; notification recipients use a polymorphic
association rather than a database foreign key.

S2-03 was verified on the working project: the migration completed and both
schema tests passed with 18 assertions.

### Demo Data

On a fresh local database, the seeder creates 10 accounts (one admin, eight
regular users and one blocked user), 20 movies with real TMDB IDs, reviews,
watchlists, public and private lists, follows, likes and other sample data.

- Regular user: `demo-user-01@example.test` / `password`
- Admin: `demo-admin@example.test` / `password`
- Blocked account: `demo-blocked@example.test` / `password`

These passwords are for local testing only. The blocked flag is demo data;
blocking sign-in still requires an application check of `is_blocked`.

The `Sprint2DemoSeeder` can be run again without duplicating its demo records.
An existing database may have more than 10 users or 20 movies because its old
records are preserved.

### Database Setup

Create the `movie_discovery` database in MySQL Workbench. Copy `.env.example`
to `.env`, set `DB_CONNECTION=mysql` and your MySQL connection details, then
generate the application key. Keep `.env` and database passwords out of Git.

Install dependencies and set up a new, empty database:

    composer install
    php artisan key:generate
    php artisan migrate --seed

For an existing database that already has the S2-03 migration, add only the
missing demo data:

    php artisan db:seed --class=Sprint2DemoSeeder

Do not run `migrate:fresh` on your working database. It deletes its tables and
data. The S2-04 seeder adds records without resetting the database.

To check the seed data in MySQL Workbench, run `docs/verify-sprint2-seed.sql`.

### Showcase data (full demo)

For demos and screenshots, `ShowcaseSeeder` fills every feature with realistic
data. It includes 30 members with names, bios, languages and themes, and 68 real
movies with posters, trailers, directors and cast. It also adds follows, a busy
feed, reviews and likes, watch history, watchlists, shared lists, movie nights in
every status, discussion rooms, badges, notifications and AI review summaries.

    php artisan db:seed --class=ShowcaseSeeder

It runs only in `local`, `testing` and `staging`, inside one transaction, and it
can run again without duplicating anything. Coordinate with the team before
running it against shared Development. The content lives in
`database/seeders/Showcase/data/`. Every account uses the password `password`.

| Account | Email | What it shows |
|---|---|---|
| Admin | `rita.azar@example.test` | Moderation, hidden review and message, AI usage |
| Power user | `karim.nassar@example.test` | All 10 badges, 25 followers, hosts movie nights |
| Busy feed | `lea.haddad@example.test` | Feed, shared lists, planning a movie night |
| New member | `elias.saad@example.test` | Onboarding, empty feed, follow suggestions |
| Private profile | `zeina.khoury@example.test` | Hidden profile, large watchlist |
| Blocked | `victor.hale@example.test` | Blocked spam account |

Test: `php artisan test --filter=ShowcaseSeederTest`.

### Run Locally

    php artisan serve

Start the server from the project folder after completing database setup.

### Tests

    php artisan test
    php artisan test --filter=Sprint2SchemaTest
    php artisan test --filter=Sprint2DemoSeederTest

The schema test checks new fields, relationships and duplicate protection. The
demo seeder test checks a fresh database and a second seed run.

S2-04 was verified on the working project: both seeder tests passed with 35
assertions, the MySQL seed completed, and the Workbench query showed one blocked
user, 20 real TMDB movie IDs, and records in the related tables.

Tests use an in-memory SQLite database configured in phpunit.xml.
PHP's pdo_sqlite extension must be enabled.

### Movie API

Set TMDB_READ_ACCESS_TOKEN in .env to enable live movie searches
and movie details. Never commit .env or API tokens.

### Saving a movie locally — S2-06

Movies come from TMDB. Before a user reviews a movie, adds it to the watchlist
or puts it in a list, save it locally with `LocalMovieService`. Always use this
service; never create `Movie` rows by hand.

```php
use App\Exceptions\TmdbMovieNotFoundException;
use App\Services\LocalMovieService;

public function store(Request $request, LocalMovieService $localMovies)
{
    try {
        $movie = $localMovies->findOrCreate((int) $request->input('tmdb_id'));
    } catch (TmdbMovieNotFoundException $e) {
        abort(404, 'Movie not found.');
    }

    // Use $movie->id (the local id) for reviews, watchlist items and lists.
}
```

- It returns the saved movie if `tmdb_id` already exists, without calling TMDB.
- Otherwise it fetches the movie from TMDB and saves it and its genres in one
  database transaction. Calling it twice with the same id gives one row.
- An unknown TMDB id throws `TmdbMovieNotFoundException`, and nothing is saved.
- Other TMDB failures (no connection, invalid token) are rethrown; catch
  `ConnectionException`, `RequestException` or `RuntimeException` as in
  `MovieController`.
- Tests: `php artisan test --filter=LocalMovieServiceTest`

## Continuous Integration (Azure Pipelines)

Every pull request into `dev` or `main` is built and tested automatically by
`azure-pipelines.yml`. A pull request can only be completed when its build is green.

### What the pipeline checks

1. `composer install` from `composer.lock`
2. Laravel Pint code style (warning only for now)
3. `php artisan test` (PHPUnit, in-memory SQLite, no real TMDB calls)
4. `php artisan migrate:fresh --seed` on an empty SQLite database

### Run the same checks locally (Git Bash)

```bash
composer install
php artisan test
./vendor/bin/pint --test
```

Run the fresh migration check only against a separate empty test database. It
wipes all tables in the selected database.

### When the build fails

1. Open the pull request, then the failed **build validation** check, then the failed step.
2. **Tests** tab: shows which test failed and why. Download the `laravel-logs` artifact for stack traces.
3. Fix locally, commit and push to the same branch. The build re-runs by itself.

### Rules for tests

- Tests must not call the real TMDB API. Use `Http::fake()`.
- Tests must not need a `.env` secret (the CI has no `TMDB_READ_ACCESS_TOKEN`).
- New features should ship with at least one feature test.

## Google Login — S2-13

Google login uses Laravel Socialite and the existing social_accounts table.

### Local setup

1. Run `composer install`.
2. Create a Web application OAuth client in Google Cloud.
3. Add this authorized redirect URI exactly:

   http://127.0.0.1:8000/auth/google/callback

4. Set these values in your local `.env`:

   ```env
   GOOGLE_CLIENT_ID=your_google_client_id
   GOOGLE_CLIENT_SECRET=your_google_client_secret
   GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/auth/google/callback
   ```

5. Run `php artisan config:clear`.
6. Start Laravel with `php artisan serve`.
7. Open http://127.0.0.1:8000/login and select Continue with Google.

Keep real credentials only in `.env`. Leave the client ID and secret
placeholders empty in `.env.example`. Never commit OAuth credentials.

If Google restricts access while the OAuth app is in Testing mode,
add the intended accounts under Google Auth Platform → Audience → Test users.

### Account behavior

- New Google accounts receive the regular user role and a null local password.
- A matching verified email links Google to the existing account.
- Existing passwords and roles are preserved.
- Returning users are identified by their Google provider ID.
- Blocked accounts cannot sign in through Google.
- Cancelled sign-in and invalid session state return an error to the login page.

### Tests

Run `php artisan test --filter=GoogleLoginTest`.

Google responses are mocked; tests require no real Google credentials
or network access. The full suite passed with 91 tests and 429 assertions.

Avatar upload tests also require PHP's GD extension.

## GitHub Login — S2-14

GitHub login uses Laravel Socialite and the existing social_accounts table.

### Local setup

1. In GitHub, open Settings → Developer settings → OAuth Apps.
2. Register an OAuth app with:
   - Homepage URL: http://127.0.0.1:8000
   - Authorization callback URL: http://127.0.0.1:8000/auth/github/callback
3. Generate a client secret.
4. Set the credentials only in your local `.env`:

   ```env
   GITHUB_CLIENT_ID=your_github_client_id
   GITHUB_CLIENT_SECRET=your_github_client_secret
   GITHUB_REDIRECT_URI=http://127.0.0.1:8000/auth/github/callback
   ```

5. Run `php artisan config:clear`.
6. Open http://127.0.0.1:8000/login and select Continue with GitHub.

Keep credential placeholders empty in `.env.example`.
Never commit real credentials.

### Account behavior

- Requires a verified primary GitHub email, including private addresses.
- A matching email links GitHub to the existing user, including Google users.
- Existing passwords and roles are preserved.
- New accounts receive the regular user role and a null local password.
- Returning users are identified by their GitHub provider ID.
- Blocked accounts cannot sign in.
- OAuth access tokens are not stored in the database.

### Tests

Run `php artisan test --filter=GitHubLoginTest`.

Tests mock Socialite and GitHub's email API and require no real credentials.
The full suite passed with 105 tests and 550 assertions.

## Change Password — S2-11

Users with a local password can change it from My profile → Edit my profile.

- Requires the correct current password.
- New passwords require at least 8 characters and matching confirmation.
- The new password must differ from the current password.
- Passwords are hashed automatically.
- The session ID and remember token are rotated after a successful change.
- Requests are limited to six attempts per minute.
- Google/GitHub-only accounts can use Forgot password to create a local password.

Browser checks passed. The full suite passed with 117 tests and 607 assertions.

Run the focused tests with:
php artisan test --filter=ChangePasswordTest

## Password Reset — S2-12

Select Forgot password? on the login page to request a reset link.

### Local testing

Set these values in your local `.env`:

```env
APP_URL=http://127.0.0.1:8000
MAIL_MAILER=log
```

Run `php artisan config:clear`.

Reset emails are written to `storage/logs/laravel.log`, not sent to an inbox.
Find the latest Reset Password Notification and open its reset URL locally.
Do not share reset links or commit logs.

### Behavior

- Reset links expire after 60 minutes and can be used once.
- Reset emails have a 60-second cooldown per account.
- Request responses do not reveal whether an account exists.
- Blocked accounts cannot request or complete resets.
- Google/GitHub-only users can create a local password without losing social login.
- Successful resets redirect to login and rotate the remember token.

Real inbox delivery requires SMTP configuration and is deferred.

Run focused tests with `php artisan test --filter=PasswordResetTest`.

## Sprint 3 schema and demo (S3-06)

The Sprint 3 schema migration adds movie night scheduling dates, invitation metadata, discussion room memberships and moderation fields, preference onboarding and calendar sequence fields, and review/search indexes. The [Sprint 3 ERD](docs/erd-sprint3.md) lists the 26 application tables and 45 foreign keys.

On a local database, `php artisan migrate` applies the new migration and `php artisan db:seed --class=Sprint3DemoSeeder` adds repeatable demo nights, rooms and preferences after Sprint 2 users and movies have been seeded. `php artisan test --filter=Sprint3SchemaTest` checks the schema and seeder. The manual `LoadTestSeeder` is only for a disposable performance database; follow [the benchmark guide](docs/performance-sprint3.md). Do not use `migrate:fresh` on a working database.

## Sprint 3 review sentiment (S3-09)

Reviews are classified locally from English or French review text and the 1–5 rating whenever authors create or edit them. The movie page shows visible reviews' positive, neutral and negative totals and filters, while hidden reviews never enter the summary. On an existing database, run `php artisan reviews:sentiment` to classify older reviews with null sentiment; `php artisan reviews:sentiment --force` recalculates every review. The dictionaries live in `config/sentiment.php`. Run `php artisan test --filter=SentimentAnalyzerTest` and `php artisan test --filter=ReviewSentimentTest` for focused tests.

## Sprint 3 spoiler warnings (S3-29)

Authors can mark a review as containing spoilers when creating or editing it. The review body is collapsed for other members on movie pages, profiles and the feed; authors and admins see it with a warning badge. `php artisan migrate` adds the `reviews.has_spoilers` flag with a default of false for existing reviews. Run `php artisan test --filter=SpoilerWarningTest` to verify this behavior.


## Shared Supabase databases

We use separate Supabase projects for Development and Production.
Laravel connects directly through PostgreSQL, using the session pooler.

### Teammate setup

1. Pull the latest `dev` branch and run `composer install`.
2. Enable `pdo_pgsql` in your active PHP configuration.
   Find it using `php --ini`.
3. Obtain Development database credentials privately from the project owner.
4. Update your local `.env`:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=your-development-session-pooler-host
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=your-development-pooler-username
DB_PASSWORD="your-development-database-password"
DB_CHARSET=utf8
DB_SSLMODE=require
```

Remove any existing `DB_URL` value so it does not override these settings.
Keep credentials and `.env` out of Git.

The database is far away, so every query is a network round trip. These
three lines in `.env` keep local pages fast:

```dotenv
SESSION_DRIVER=file
CACHE_STORE=file
DB_PERSISTENT=true
```

- `SESSION_DRIVER=file` and `CACHE_STORE=file` keep sessions and cached data
  on your machine instead of reading and writing them in Supabase on every page.
- `DB_PERSISTENT=true` reuses the database connection between requests.
  Opening a new one takes about half a second.

Queries are also sent in one round trip instead of three
(`DB_DISABLE_PREPARES`, on by default in `config/database.php`).

Clear cached configuration:

```bash
php artisan config:clear
```

Restart the local application server if it is running.

Everyone using this Development database sees the same saved records.
Uploaded files remain local unless shared storage is configured separately.

### Migrations and seeding

A designated teammate runs new migrations against Development after
the team agrees the schema changes are ready:

```bash
php artisan migrate --database=pgsql
```

Default seeding creates only the required `user` and `admin` roles:

```bash
php artisan db:seed --database=pgsql
```

Demo data is optional and must be explicitly requested.
Coordinate with the team before running this against shared Development:

```bash
php artisan db:seed --database=pgsql --class=DemoSeeder
```

Never run `migrate:fresh`, `migrate:refresh`, or `db:wipe` against either
shared database.

### Production connection

Production credentials are configured separately using:

```dotenv
PROD_DB_HOST=your-production-session-pooler-host
PROD_DB_PORT=5432
PROD_DB_DATABASE=postgres
PROD_DB_USERNAME=your-production-pooler-username
PROD_DB_PASSWORD="your-production-database-password"
```

Keep `DB_CONNECTION=pgsql` for everyday development.
Authorized maintainers can target Production for individual commands:

```bash
php artisan migrate --database=pgsql_production
php artisan db:seed --database=pgsql_production --class=RoleSeeder
```

Do not run demo or load-test seeders against Production.
The demo seeder's environment check does not identify which database
project a connection targets.

### Automated tests

The test configuration uses temporary SQLite in memory, separate from
both Supabase projects:

```bash
php artisan config:clear
php artisan test
```

These tests verify application behavior on SQLite. PostgreSQL-specific
behavior also requires verification against a separate PostgreSQL test database.
## Sprint 3 top reviewers leaderboard (S3-30)

Signed-in members can open `/leaderboard` from Public lists or the account menu. The page ranks the top 20 eligible reviewers for this week, this month or all time. Each visible review earns two points and each helpful like on that review earns one point; hidden reviews, blocked members and private activity are excluded. Rankings are cached for ten minutes per period. A member outside the top 20 can see their own rank. Run `php artisan test --filter=LeaderboardTest` for focused tests. No migration is required.

## Sprint 3 taste match (S3-27)

When a signed-in member opens someone else's profile and that person's activity is visible, the page shows a taste match percentage, shared favorites, and movies with strongly different ratings. The score combines ratings on at least three commonly reviewed movies (60%), favorite genre overlap (25%), and watched movie overlap (15%). Unavailable signals are skipped and the remaining weights are normalized. Hidden reviews are excluded and watch history is used only for the score, never shown as a list. Results are cached for 30 minutes per unordered pair. There is no new migration. Run `php artisan test --filter=TasteMatch` for the focused tests.

## Sprint 3 achievements and badges (S3-26)

Ten badges recognize visible reviews, distinct watched movies and genres, public lists, followers, confirmed movie nights, and discussion messages. Earned badges appear on a member's visible profile; the owner can see progress for locked badges on the badges page. New awards create an in-app notification and are never removed. Blocked accounts cannot earn new badges.

After copying these files, run `php artisan migrate`, `php artisan db:seed --class=BadgeSeeder`, and once for existing members `php artisan badges:backfill`. The normal `DatabaseSeeder` also seeds the badge catalogue on fresh setups. In production, run `php artisan queue:work` for queued badge listeners; local testing with the sync queue processes them immediately. Focused tests: `php artisan test --filter=BadgeTest`.

## Sprint 3 weekly email digest (S3-39)

Members turn on «Weekly email» in the Notifications card of `/profile/edit` (off by default). Every Friday at 10:00 Beirut time `php artisan digest:send` queues one email per subscribed, unblocked member with a verified email address who received no digest in the last 6 days. It lists upcoming releases in favourite genres, reviews from followed members, movie nights of the coming week and the unread notification count. Empty sections are skipped, and nothing is sent when all are empty. Each email has a signed one-click unsubscribe link.

Run `php artisan migrate` first. Sending needs two processes: the scheduler (`php artisan schedule:work` locally, or `php artisan schedule:run` every minute from cron) and a queue worker (`php artisan queue:work`). The Azure startup script starts neither. `APP_URL` must be the public address of the site (https in production), because it is used for every link in the email, including the signed one. Locally, `MAIL_MAILER=log` writes the email to `storage/logs`. To test one member: `php artisan digest:send --user=1`. Focused tests: `php artisan test --filter=WeeklyDigestTest`.

## Deployment — S3-03

The application is hosted on Azure App Service using PHP 8.3 on Linux.
Both websites share `plan-movieapp-g5` in Spain Central.

### Deployment targets

- Staging: https://movieapp-g5-staging-bqgfdbh4f9fygshe.spaincentral-01.azurewebsites.net
- Production: https://movieapp-g5-prod-bqgtgwd4emcfdthn.spaincentral-01.azurewebsites.net

Staging connects to Supabase Development. Production connects to the
separate Supabase Production database.

### Pipeline

- Build runs tests, checks migrations and demo seeders on isolated SQLite,
  and publishes `app/app.zip` without development dependencies or `.env`.
- Merges into `dev` deploy Staging automatically after Build succeeds.
- Merges into `main` deploy Production after Build succeeds and another
  team member approves the `production` environment.
- Feature-branch and PR validation runs do not deploy.

Code style currently reports warnings without blocking the build.

### Configuration

The Azure Resource Manager service connection is `azure-movieapp`,
scoped to `rg-movieapp-g5`.

Configuration is stored in Azure DevOps variable groups:

- `movieapp-staging`
- `movieapp-production`

These contain APP_*, DB_*, SESSION_*, CACHE_STORE, QUEUE_CONNECTION,
LOG_CHANNEL, TMDB_READ_ACCESS_TOKEN, GOOGLE_*, GITHUB_* and MAIL_* settings.
App keys, database passwords, API tokens and client secrets are marked secret.
The deployment pipeline copies these settings into the corresponding Web App.

OAuth callback URLs are registered separately for localhost, Staging
and Production. Each hosted environment has its own persistent APP_KEY.

For speed, set `SESSION_DRIVER=file` and `CACHE_STORE=file` in both variable
groups. With `database`, every page makes extra round trips to Supabase for
the session, the cache and the rate limiter. Files on the Web App are enough
as long as each website runs on a single instance. Signed-in members are
logged out once when the driver changes.

### Startup and checks

`deploy/startup.sh` configures the public web root, runs pending migrations
with `migrate --force`, creates the storage link and rebuilds Laravel caches
(config, routes, views and events).

Deployment checks request `/up` and `/login`.

Production never runs demo seeders or destructive migration resets.
Jobs currently run synchronously with `QUEUE_CONNECTION=sync`.

### Rollback

Open the last successful pipeline run from `main` and rerun its
Deploy_Production stage, obtaining the required approval.

This redeploys that run's application ZIP. It does not reverse database
migrations. Confirm schema compatibility before rolling back application code.

Basic B1 does not provide deployment slots, so rollback uses ZIP redeployment.

## Monitoring and alerts — S4-07

Production and staging are watched by Azure Monitor. Every alert e-mails the whole team
(action group `ag-movieapp-team`), and [docs/runbook.md](docs/runbook.md) says what to do for each.

- **Availability:** Application Insights `ai-movieapp-g5` calls `/up` every 5 minutes from
  Amsterdam, Paris and London.
- **Logs:** each website sends its HTTP log and its console output (Laravel logs to stderr) to
  the Log Analytics workspace `law-movieapp-g5`, kept 30 days with a 1 GB daily cap.
- **Alerts:** site down for 10 minutes · more than 10 HTTP 5xx in 5 minutes · average response
  time above 3 s for 10 minutes · more than 20 «TMDB request failed» log lines in 10 minutes.
- **TMDB failures** are logged by `MovieApiService` as one warning with the endpoint path and the
  HTTP status only (no query, token or member data). A 404 is a normal answer and is not logged.

The resources are defined in `infra/monitoring.bicep`. To create or update them, run the pipeline
manually (Pipelines → *Run pipeline*), tick **Deploy the monitoring and alert resources** and enter
the team e-mails, comma-separated. Re-running it is safe.

App Service's codeless Application Insights agent does not support PHP, so request counts, errors
and response times come from the websites' own metrics and logs instead.

## Public REST API — S4-06

A JSON API under `/api/v1` for members' own scripts and apps, secured with Laravel Sanctum
personal access tokens. Members create (read only, or read and write), list and revoke tokens on
**Edit profile → API tokens** (`/profile/api-tokens`); the token is shown once and stored hashed.
Endpoints cover the member, movie search and details, a movie's reviews, the watchlist, reviews,
lists and the feed. 60 requests a minute per token; errors are always JSON.

After pulling: `composer install` (adds `laravel/sanctum`) and `php artisan migrate`.
Full reference with curl examples: [docs/api.md](docs/api.md).

## AI movie assistant — S4-21

**Ask MovieApp** (`/assistant`) turns a sentence such as «a short sci-fi movie with a twist ending»
into 6 real TMDB movies with a reason each, and the movie page shows **What members say**, a short
AI summary of the reviews. The model (OpenAI by default, Gemini optional) never invents movies: it only parses the
request and explains TMDB results. 20 questions per member per day, every call logged in
`ai_requests`.

Set `AI_API_KEY` in `.env` (an OpenAI key; `AI_PROVIDER=gemini` takes a Google AI Studio key) and run `php artisan migrate`; without
a key both features switch themselves off. Details: [docs/ai-assistant.md](docs/ai-assistant.md).

## End-to-end browser tests (S3-14)

Install dependencies and Chromium:

    composer install
    npm ci
    npx playwright install chromium

Run the browser suite:

    npm run e2e

The suite starts Laravel at http://127.0.0.1:8010 using APP_ENV=e2e.
Before each suite run, e2e/prepare.php verifies the exact SQLite test
database configuration, then resets database/e2e.sqlite and seeds roles.
The application's normal .env and shared Supabase databases are not used.

Movie API responses come from tests/Fixtures/tmdb through
FixtureMovieApiService, bound only in the e2e environment.
Laravel HTTP client requests without a fake are blocked in e2e.

Five journeys currently cover registration/login, search/review/watchlist,
watchlist-to-history, follow/feed, and movie-night invitations/voting.
The sixth journey, admin review and discussion moderation, is pending
the admin discussion moderation feature.

Tests create their own member accounts. Run one journey with:

    npm run e2e -- e2e/j1-auth.spec.ts

Open the HTML report with:

    npx playwright show-report

CI runs Chromium after PHPUnit and publishes playwright-report and
playwright-results artifacts. CI retries failures once; traces and videos
for Playwright-managed contexts are recorded on the first retry.
A browser-test failure fails the build. Report any test that passes only
on retry in the PR and fix it within the sprint.

Do not commit database/e2e.sqlite, playwright-report, or test-results.
The committed .env.e2e contains disposable test settings only.

## Translations: English, Arabic, French (S3-31)

The interface is available in English, العربية (right-to-left) and Français. Members pick a language with the
switcher (login page, landing page, account menu); it is saved on their account (`users.locale`). Guests get the
language they picked, or their browser language.

### Adding text to a page

1. Wrap every sentence a member can read in `__()`, written in English:
   - Blade: `{{ __('Save changes') }}`, attributes too: `placeholder="{{ __('Search lists by title') }}"`
   - PHP (flash messages, validation messages, policies): `->with('status', __('List updated.'))`
   - Values: `__('Hosted by :name', ['name' => $night->host->name])` — never glue sentences together.
   - Counts: `trans_choice(':count movie|:count movies', $count)`
2. Add the sentence to **`lang/en.json`, `lang/ar.json` and `lang/fr.json`** (same key in all three).
   Arabic plurals have six forms: `none|one|two|3–10|11–99|100+` (see existing keys for examples).
3. Stored values stay English keys (statuses, sentiment, notification kinds); translate only when showing them:
   `{{ __(\App\Support\MovieNightStatus::label($night->status)) }}`.
4. Dates: `->translatedFormat('j M Y')` instead of `->format(...)`.
5. Left/right CSS: add a `[dir="rtl"]` rule next to the existing ones at the end of `public/css/app.css`.

### What CI checks

| Test | Fails when |
|---|---|
| `tests/Unit/TranslationKeysTest.php` | a key in `en.json` is missing from `ar.json` or `fr.json` |
| `tests/Unit/TranslationUsageTest.php` | a sentence used in `__('…')` is missing from `en.json` |
| `tests/Unit/HardcodedTextTest.php` | a view shows English text (or a placeholder/title/alt/aria-label) without `__()`, or a controller flashes an untranslated message — the failure lists file:line |
| `tests/Feature/LocalizationTest.php`, `TranslatedPagesTest.php` | the language choice, RTL layout, TMDB language, form errors or emails stop working |

Form error messages for Arabic and French are in `lang/ar/validation.php` and `lang/fr/validation.php`
(field names under `attributes`).

## Download my data (S3-28)

On **Edit profile**, members can download their own profile, reviews, lists, watchlist,
watch history, follows, movie nights, discussion messages and preferences as a ZIP
with JSON and UTF-8 CSV files. The POST export requires a recent password confirmation
(valid for three hours) and is limited to three downloads per hour. A temporary ZIP
is removed immediately after the response is streamed. The PHP **zip** extension
(`ZipArchive`) must be enabled. Social-only accounts can set a local password through
**Forgot password?** before exporting.

Run `php artisan test --filter=DataExportTest` to check the archive and access rules.

## Run with Docker (S3-22)

Docker is optional. The normal path (`php artisan serve` with your local PHP)
keeps working unchanged.

Laravel Sail runs four containers: the app (PHP 8.3 with gd, pdo_pgsql,
pdo_sqlite, intl and zip), a queue worker, a scheduler and Mailpit for reading
emails. The queue worker sends notifications, badges and the weekly digest
(S3-39); the scheduler runs `schedule:work`, which starts the digest on Fridays.
There is no database container. The app uses the shared Supabase Development
database configured in your `.env`.

### First-time setup on Windows

1. In an administrator PowerShell, run `wsl --install -d Ubuntu-24.04`,
   then restart and create your Linux user.
2. Install Docker Desktop. In Settings → Resources → WSL integration,
   enable Ubuntu-24.04.
3. Open the Ubuntu terminal and clone the repository inside the Linux file
   system, for example `~/MovieApplication`. Avoid `/mnt/c` and `/mnt/d`:
   file access there is much slower.
4. Copy `.env.example` to `.env`. Add the Supabase `DB_*` settings, then
   uncomment the settings in the Docker block (`APP_PORT=8000` and the mail
   settings). Without `APP_PORT`, Sail serves the app on port 80 and links
   built from `APP_URL` break.
5. Install PHP dependencies without a local PHP:

        docker run --rm -u "$(id -u):$(id -g)" \
            -v "$(pwd):/var/www/html" -w /var/www/html \
            laravelsail/php83-composer:latest \
            composer install --ignore-platform-reqs

6. Start the containers, then create the app key if `APP_KEY` is empty:

        ./vendor/bin/sail up -d
        ./vendor/bin/sail artisan key:generate

On macOS or Linux, skip steps 1 and 2 and install Docker Desktop or Docker
Engine instead.

The first start builds the image and downloads about 1–2 GB, so it can take
10–25 minutes. Later starts take a few seconds.

### Daily use

| Task | Command |
|---|---|
| Start | `./vendor/bin/sail up -d` |
| Stop | `./vendor/bin/sail stop` |
| Remove containers | `./vendor/bin/sail down` |
| Artisan | `./vendor/bin/sail artisan route:list` |
| Tests | `./vendor/bin/sail test` |
| Queue worker logs | `./vendor/bin/sail logs -f queue` |
| Scheduler logs | `./vendor/bin/sail logs -f scheduler` |
| Shell in the app container | `./vendor/bin/sail shell` |

- App: http://127.0.0.1:8000
- Mailpit (emails sent by the app): http://127.0.0.1:8025

All ports listen on 127.0.0.1 only. A shorter command is available with
`alias sail='sh $([ -f sail ] && echo sail || echo vendor/bin/sail)'`.

### Browser tests in Docker

    ./vendor/bin/sail npm ci
    ./vendor/bin/sail npx playwright install chromium
    ./vendor/bin/sail npm run e2e

### Shared database rules

- `sail artisan migrate` and `sail artisan db:seed` change the shared
  Supabase Development database for the whole team. Follow the
  "Migrations and seeding" rules above.
- Never run `migrate:fresh`, `migrate:refresh` or `db:wipe`.
- There is no local database to reset. `sail down -v` only removes the
  containers and the network.
- `sail test` and `sail npm run e2e` use SQLite and never touch Supabase.
- The queue worker reads the shared `jobs` table, so it may also process
  jobs queued by teammates.
- The scheduler may start the weekly digest on Fridays. Each member gets at
  most one digest every 6 days, so several running schedulers do not send
  duplicates. Stop it with `./vendor/bin/sail stop scheduler` if you do not
  want it running.

### Troubleshooting

- **The build stops with `403 Forbidden` from `archive.ubuntu.com`.** Some
  networks and antivirus web filters block Ubuntu's package installer inside
  containers. Build once on another network (for example a phone hotspot);
  the image is then cached and daily use needs no downloads.
- **`could not translate host name ...supabase.com` in the queue or scheduler
  logs.** The network dropped for a moment. Both containers restart on their
  own; check with `./vendor/bin/sail ps`.
- **Port 8000 is already in use.** Stop `php artisan serve` first, or run
  `./vendor/bin/sail stop` before going back to `php artisan serve`.
