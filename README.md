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