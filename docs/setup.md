# Local setup

Use PHP 7.1 for this legacy Laravel 5.3 application. Use a separate local environment. Point the web server document root at `public`, not the repository root (which includes configuration and a database dump).

1. Copy `.env.example` to `.env`. Configure database credentials, APP_URL and APP_TIMEZONE. Choose SEED_ADMIN_EMAIL and a new SEED_ADMIN_PASSWORD before first seeding. The defaults are local demo credentials only.
2. Create an empty MySQL database named laratime (utf8/utf8_unicode_ci matches the current database configuration).
3. Run `composer install`, then `php artisan key:generate` and `php artisan config:clear` using PHP 7.1.
4. Run `php artisan migrate`, then `php artisan db:seed` for demo data. Seeding again retains existing accounts/passwords and does not duplicate the same samples.
5. Log in with the seed administrator account. Public registration is disabled. Create other accounts through Users.

For existing installations, back up the database before `php artisan migrate`. The owner migration leaves old records unassigned and visible only to administrators. Assign their owners explicitly. The email migration stops if duplicate emails exist, including deleted accounts; resolve duplicates without blindly deleting accounts and rerun it. Do not import `id_time.sql` over an already migrated database.

The repeatable seeder resolves relationships by names and the configured administrator email; it does not assume project, work type or user IDs. Administrator role ID 1 is reserved by this legacy application. Seeding refuses to restore deleted admin accounts/roles or promote an existing ordinary user automatically.

Tests use SQLite in memory and never the configured MySQL database. Run `php vendor/phpunit/phpunit/phpunit` with PHP 7.1.
