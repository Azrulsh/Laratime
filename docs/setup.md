# LaraTime on Laravel 13

This branch runs Laravel 13 on PHP 8.4.1 or newer within PHP 8.x. PHP 8.4.27 was used for verification. Composer 2 and the standard Laravel extensions are required, plus GD and Fileinfo for image uploads and PDO SQLite for tests.

## Existing installations

1. Back up the database and `.env`. Keep the existing `APP_KEY` so encrypted application data can still be decrypted.
2. Select branch `upgrade/laravel-13` and run `composer install` with PHP 8.4. Check `php -v` and `composer check-platform-reqs`. Apache must use the same supported PHP generation as the command line.
3. Keep existing DB credentials and APP_TIMEZONE. Review `.env.example`: `CACHE_STORE` replaces `CACHE_DRIVER`, `QUEUE_CONNECTION` replaces `QUEUE_DRIVER`, and `MAIL_MAILER` replaces `MAIL_DRIVER`. Local defaults are file cache, file sessions, synchronous jobs and log mail.
4. Run `php artisan optimize:clear`, then inspect `php artisan migrate:status`. After the backup, run `php artisan migrate` for any pending migrations. Do not use `migrate:fresh`, `migrate:reset` or import the sample SQL over existing data.
5. Serve the `public` directory. For local development, `php artisan serve --host=127.0.0.1 --port=8081` serves it at http://127.0.0.1:8081. Keep APP_URL consistent with the URL used.

Migration filenames and existing tables, including `password_resets`, are preserved. New ownership columns leave legacy records unassigned and visible to administrators only. Assign ownership deliberately. Duplicate user emails stop the unique-index migration without deleting any accounts; resolve duplicates (including soft-deleted accounts) before retrying.

The upgraded application uses a distinct session cookie by default. Users should sign in again after switching framework versions. Do not rotate APP_KEY as part of the upgrade.

## Fresh local installation

Copy `.env.example` to `.env`, configure an empty database and your timezone, run `composer install`, `php artisan key:generate`, and `php artisan migrate`. For demo data, choose SEED_ADMIN_EMAIL and SEED_ADMIN_PASSWORD before `php artisan db:seed`. Repeated seeding retains account passwords and does not duplicate its samples. Public registration stays disabled; administrators create accounts through Users.

## Checks

`composer test` runs PHPUnit 12 with SQLite in memory. The test configuration forces this connection and never runs migrations on the application's MySQL database. `npm run check:js` checks the existing browser script; no frontend build or Node package installation is required because this application serves static CSS/JS and CDN assets.

`composer check` verifies config, route and Blade compilation. Run `php artisan optimize:clear` afterward to remove generated caches during local development. `composer audit` checks installed dependencies for known advisories.

## Switching back

The previous application remains on `fix/laratime-30-issues`. Git does not version the ignored vendor directory or `.env`: switching branches requires reinstalling dependencies with the PHP version appropriate to that branch. A database backup is the rollback path for applied schema/data changes; changing branches does not undo database migrations.