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

### Local Demo Admin

The database seeder creates this account in local and testing environments:

- Email: demo-admin@example.test
- Password: password

These credentials are for local testing only.

### Database Setup

Configure the MySQL connection in .env and create the movie_discovery database.

For a new, empty database, run:

    php artisan migrate --seed

The demo seeder is intended to run once on a fresh database.

### Run Locally

    composer install
    php artisan serve

For a fresh setup, copy .env.example to .env, configure the database,
and run php artisan key:generate before starting the application.

### Tests

    php artisan test

Authentication has 17 feature tests. The complete suite currently passes
19 tests with 83 assertions.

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
cp .env.example .env && php artisan key:generate
php artisan test
./vendor/bin/pint --test      # add --dirty to only check changed files; run ./vendor/bin/pint to fix
```

Do not run `migrate:fresh` against your own working database. It wipes all tables.

### When the build fails

1. Open the pull request, then the failed **build validation** check, then the failed step.
2. **Tests** tab: shows which test failed and why. Download the `laravel-logs` artifact for stack traces.
3. Fix locally, commit and push to the same branch. The build re-runs by itself.

### Rules for tests

- Tests must not call the real TMDB API. Use `Http::fake()`.
- Tests must not need a `.env` secret (the CI has no `TMDB_READ_ACCESS_TOKEN`).
- New features should ship with at least one feature test.