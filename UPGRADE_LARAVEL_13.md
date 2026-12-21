# Laravel 13 Upgrade

## Target

- Laravel Framework: `^13.0` (latest stable release checked: 13.48.0)
- PHP: `^8.3`
- Laravel Tinker: `^3.0`
- PHPUnit: `^12.5`

## Upgrade notes

This branch contains the application-level compatibility refactor and new dependency constraints. The Composer lockfile must be regenerated before installing or deploying the upgraded application.

Run from the project root with PHP 8.3+ and Composer 2:

```bash
composer update -W
php artisan optimize:clear
php artisan test
npm ci
npm run build
```

Review and commit the generated `composer.lock` after the dependency solver completes. Do not deploy while the lockfile still reflects Laravel 11.

## Application changes

- Updated dependency constraints for Laravel 13 and compatible development tooling.
- Typed the application bootstrap middleware and scheduler callbacks.
- Removed unused bootstrap imports and retained role middleware aliases and the rental-availability scheduler.
- Added Laravel 13 cache deserialization hardening.
- Aligned cache and Redis prefixes and session cookie naming with Laravel 13 defaults.
- Configured JSON session serialization. Existing serialized sessions may require users to sign in again after deployment.
- Isolated PHPUnit database tests on in-memory SQLite instead of relying on ambient environment variables.
- Set the example timezone to Asia/Jakarta and file sessions as the default because this repository has no sessions-table migration.
- Fixed a missing DB facade import in the rental-log price migration rollback.

## Compatibility checks still required

- Regenerate `composer.lock` with `composer update -W`.
- Run the PHPUnit suite and Vite production build.
- Review the generated dependency tree for required PHP extensions.
- Verify PHP 8.3+ and required extensions on the hosting account.
- Test database migrations and authentication, image uploads, rental creation, cancellation, and scheduled availability against a disposable MySQL database before production deployment.

No production database migration or deployment is performed by this upgrade.
