# LaraTime

A Laravel 13 application for tracking time by project and work type, with reports and administrator-managed accounts.

Requires PHP 8.4.1+, Composer 2, a supported MySQL server, and GD/Fileinfo. Tests use SQLite in memory. The interface serves existing Bootstrap assets directly and does not require a frontend build.

See [setup](docs/setup.md), [upgrade notes](docs/laravel-13-upgrade.md), [access rules](docs/access-control.md) and [timekeeping](docs/timekeeping.md).

```sh
composer install
# Configure .env; preserve APP_KEY and back up the database for existing installations.
php artisan optimize:clear
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8081
```

Run `composer test`, `npm run check:js` and `composer audit` for verification. Public registration is disabled; administrators provision accounts. Demo seeding is optional and repeatable. Configure a new administrator password before using it.

Originally generated as a QuickAdminPanel demo. The Laravel 5.3 version with the thirty-issue repair history remains on branch `fix/laratime-30-issues`.