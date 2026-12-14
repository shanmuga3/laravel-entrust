# Changelog

All notable changes to this project are documented in this file. The project follows [semantic versioning](https://semver.org).

## [13.0.0] - 2026-12-14

The first GitHub release since 7.0, and the release for Laravel 13. It includes every change from 7.0.1, 7.1.0 and 8.0.0 below: typed APIs, Laravel Gate integration, a cache key per user and per role, a seeder that is safe to run more than once, `syncRoles()` and `getRoles()`, and fixes to the `ability` middleware, `owns()`, role and permission caching and mass assignment. From now on the package's major version follows Laravel's.

Read [UPGRADE.md](UPGRADE.md) before upgrading from 7.x.

### Changed

- Requires Laravel 13 and PHP 8.3 or newer. Laravel 12 is supported by 8.x, and Laravel 10 and 11 by 7.x.

### Removed

- Support for Laravel 12 and PHP 8.2.

## [8.0.0] - 2026-12-14

Read [UPGRADE.md](UPGRADE.md) before upgrading.

### Added

- A `Gate::before()` hook that grants abilities matching the user's Entrust permission names, so `$user->can()`, `@can`, `$this->authorize()` and the `can:` middleware work with Entrust permissions alongside Policies. Turn it off with `entrust.gate.register`.
- `entrust.user_key_type` (`bigint`, `uuid` or `ulid`) for the user column of the generated `role_user` table.
- `entrust_seeder.truncate_tables` to empty the roles, permissions and pivot tables before seeding.
- `$role->flushUsersCache()` and `$permission->flushRolesCache()`. `flushCache()` on users and roles, `cachedRoles()` and `rolesCacheKey()` on users are public.

### Changed

- Requires Laravel 12 or 13 and PHP 8.2 or newer.
- Parameter and return types on every method, and `declare(strict_types=1)` in every package file.
- The user trait no longer overrides Laravel's `can()`. `LaravelEntrustUserInterface` declares `hasPermission()` instead of `can()`.
- Caching works on every cache store. Each user's roles and each role's permissions have their own key, and changes clear only the affected keys. Renaming a role or permission is seen at once.
- The generated seeder no longer truncates anything by default, never truncates the users table, and reuses existing roles, permissions and users (by name or email), so it can run more than once.
- The default `entrust_seeder.user_roles` is empty. It created `admin@gmail.com` with the password `123456`.
- The generated migration is an anonymous class and uses `foreignId()->constrained()`.
- `attachRole()`, `detachRole()` and `syncRoles()` throw `InvalidArgumentException` for an invalid role. `ability()`'s option errors have messages.
- The Artisan commands return exit codes, and `laravel-entrust:setup` stops when a command fails.

### Removed

- Support for Laravel 10 and 11 and PHP 8.1.
- `can()` on `LaravelEntrustUserTrait`.
- Cache tags: `Helper::flushCache()`, and the tag argument of `Helper::remember()`.

## [7.1.0] - 2026-12-14

### Added

- `$user->getRoles()` returns the names of the user's roles. It returned `null` before.
- `$user->syncRoles($roles)` sets the user's roles to exactly the given roles (models, ids or arrays with an `id` key) and flushes the cached roles. Called without arguments it still only flushes the cache.
- `LaravelEntrust::user($guard)` takes an optional guard name.
- `Shanmuga\LaravelEntrust\LaravelEntrust` can be resolved from the container by class name.
- `EntrustRole` implements `LaravelEntrustRoleInterface`.

### Changed

- When `entrust.middleware.handling` is `redirect`, requests that expect JSON get the `abort` response (403 by default) instead of a redirect.
- `composer.json` declares the Illuminate components the package uses (auth, cache, console, contracts, database, http, routing, view) instead of only `illuminate/support`.
- The middleware is always registered with `aliasMiddleware()`.
- Config comments and command messages no longer refer to Laratrust, and the `migrationSuffix` comment describes the setting.

### Removed

- The empty `src/Routes/web.php` file and the `loadRoutesFrom()` call that loaded it.
- The deprecated `$defer` property and an incorrect container alias in the service provider.

## [7.0.1] - 2026-12-14

### Fixed

- The `ability` middleware no longer throws an error on every request. Its guard and `validate_all` parameters (`ability:roles,permissions,guard,true`) are now applied, and it checks every guard when `entrust.defaults.guard` is an array.
- `owns()`, `hasRoleAndOwns()` and `canAndOwns()` are now implemented on the user trait. They were advertised by the `LaravelEntrust` facade but threw a `BadMethodCallException`.
- `attachRole()` and `detachRole()` now flush the cached roles, so the change is seen immediately on cache stores that support tags.
- Deleting a role now flushes the cached roles of its users.
- `attachPermission()` and `detachPermission()` accept a model, an id, a numeric string or an array with an `id` key. Other values throw an `InvalidArgumentException` instead of attaching id `0`.
- Force deleting a soft-deleting permission now removes its role links. Before, they were never removed.
- `EntrustRole` and `EntrustPermission` make `name`, `display_name` and `description` mass assignable, so the generated seeder and `Role::create([...])` work with the generated models.
- The Blade directives call the facade by its full class name, so they work when the `LaravelEntrust` alias is not registered.
- The generated migration imports the `Schema` facade.
- `hasRole()` accepts a pipe-separated string (`'admin|owner'`), like `hasPermission()` does.
- `Role::hasPermission()` supports pipe-separated strings and wildcards (`'*-users'`), like the user method.
- `hasRole(null)` and `hasPermission(null)` return `false` without a PHP deprecation warning.
- The traits boot through `bootLaravelEntrust*Trait()` methods instead of overriding `boot()`, so a model's own `boot()` method no longer disables them.

### Added

- `entrust.cache.enabled` and `entrust.cache.expiration_time` settings. The cache lifetime was read from `cache.ttl`, which Laravel does not define, so it was always 60 seconds; the default stays 60.
- A test suite (Orchestra Testbench), PHPStan with Larastan, Laravel Pint, and a GitHub Actions workflow testing Laravel 10 to 13 on PHP 8.1 to 8.5.

## [7.0] - Laravel 13 support

- Allow Laravel 13.
