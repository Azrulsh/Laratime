# Laravel 13 migration notes

The small Laravel 5.3 application was ported onto the Laravel 13 application lifecycle. The branch retains the existing data model, migration filenames, Bootstrap interface, ownership rules and the previous regression suite.

- Modern `bootstrap/app.php` and `bootstrap/providers.php` replace the old kernels, provider list and bootstrap autoloader.
- Explicit controller class routes replace legacy namespace strings. Standard login, logout and password reset route names support the current authentication and notification APIs. Public registration remains disabled.
- Authentication uses Auth, RateLimiter, session regeneration/invalidation and the current password broker. Existing password hashes and APP_KEY remain usable.
- Native Blade forms replace unsupported LaravelCollective. Update forms bind current model values, preserve validation input and include CSRF/method fields. Pagination retains Bootstrap styling through an application-owned view.
- Model observers register from the application provider, outside model boot recursion. Audit events distinguish create, update and delete.
- Carbon 3 report aggregation reads raw stored timestamps so custom display formats do not break parsing.
- Intervention Image 3 uses the GD driver while retaining image validation, random PNG filenames, bounded dimensions and cleanup on failure.
- Seeders and the user factory use modern namespaces. PHPUnit 12 keeps the previous regression coverage and adds authentication, reset, CRUD form and legacy-data migration checks.
- The unused Gulp/Elixir/Vue build scaffold is removed. Existing served assets remain; `npm run check:js` is the only Node check.

The installed lockfile targets PHP 8.4.1+ (verification used PHP 8.4.27). See [setup](setup.md) before applying this branch to an existing database. Automated verification uses SQLite; validate against a restored copy of the target MySQL database before deployment.

References: [Laravel 13 upgrade guide](https://laravel.com/php/docs/13.x/upgrade), [release notes](https://laravel.com/php/docs/13.x/releases), and [Intervention Image 3](https://image.intervention.io/v3).