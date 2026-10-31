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
