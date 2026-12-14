# Upgrade guide

## Upgrading to 13.0

13.0 is the release for Laravel 13. It needs PHP 8.3 or newer. From now on the package's major version follows Laravel's: 13.x for Laravel 13, 14.x for Laravel 14. On Laravel 12, use 8.x (the `8.x` branch). On Laravel 10 or 11, stay on 7.x.

```bash
composer require shanmuga/laravel-entrust:^13.0
```

### From 7.x

13.0 includes all the changes made in 8.0: Laravel Gate integration, typed methods, a new seeder and per-key caching. Follow every step in [From 7.x to 8.0](#from-7x-to-80) below. Most applications need only steps 1 to 3: update the requirement, add the new config settings, and check how they call `$user->can()`.

### From 8.x

The code and API did not change between 8.0 and 13.0. Only the Laravel and PHP requirements did, so updating the requirement is enough.

## From 7.x to 8.0

8.0 drops old Laravel versions, adds types everywhere, and changes how `can()`, the seeder, the migration and the cache work. Most applications need only steps 1 and 2. Read the rest if you override package methods, call the seeder in production, or depend on the cache tags.

### 1. Requirements

Laravel 12 or 13 and PHP 8.2 or newer (Laravel 13 needs PHP 8.3). On Laravel 10 or 11, stay on 7.x.

```bash
composer require shanmuga/laravel-entrust:^8.0
```

### 2. Republish or update the config

Two settings were added to `config/entrust.php`. The defaults are used when they are missing, so this is optional, but copy them in if you want to change them:

```php
// Type of users.id for the generated migration: bigint, uuid or ulid
'user_key_type' => 'bigint',

// Let Laravel's Gate answer Entrust permission names
'gate' => [
    'register' => true,
],
```

`config/entrust_seeder.php` gained `'truncate_tables' => false`, and its sample user is now commented out. See step 4.

### 3. `$user->can()` now goes through Laravel's Gate

In 7.x the user trait replaced Laravel's `can()` with its own, so Policies never ran: `$user->can('update', $post)` treated `$post` as the `$requireAll` flag.

In 8.0 the trait no longer defines `can()`. Laravel's own `can()` is used, and the package registers a `Gate::before()` hook that grants any ability matching one of the user's permission names.

What still works the same:

- `$user->can('edit-post')`, pipe strings such as `'edit-post|create-post'`, and wildcards such as `'*-users'`.
- The `LaravelEntrust::can()` facade method and the `@permission` Blade directive. They call `hasPermission()` and still accept `$requireAll`.

What changes:

- `$user->can([...], true)` no longer means "require all". Laravel's `can()` with an array already requires every ability, and `true` is passed to your Gate callbacks as an argument. Use `$user->hasPermission([...], true)` or `$user->canAny([...])` instead.
- `@can`, `$this->authorize()`, `Gate::allows()` and the `can:` middleware now pass for users with a matching Entrust permission.
- Policies run again for users without a matching permission.
- A user with a permission named exactly like a policy ability (for example `update`) is granted that ability for every model. Rename such permissions, for example to `update-post`.

To keep Gate checks separate from Entrust permissions, set `entrust.gate.register` to `false`. `$user->can()` is then a pure Gate check, and you call `hasPermission()` or `isAbleTo()` for Entrust permissions.

Search your code for `->can(` on user models and check each call.

### 4. The seeder no longer empties tables or creates a default admin

The generated `LaravelEntrustSeeder` used to truncate the users table along with the roles, permissions and pivot tables, and the default config created `admin@gmail.com` with the password `123456`.

In 8.0:

- Nothing is truncated unless `entrust_seeder.truncate_tables` is `true`. Even then the users table is kept.
- Roles, permissions and users are found by name or email and reused, so the seeder can run more than once.
- `user_roles` is empty by default.

An existing `database/seeders/LaravelEntrustSeeder.php` is not changed. To get the new seeder, delete that file and run `php artisan laravel-entrust:seeder`. If you published `entrust_seeder.php` and it still lists `admin@gmail.com` with `123456`, remove that user, and change the password of any account created from it.

### 5. The generated migration

New migrations from `laravel-entrust:migration` are anonymous classes and use `foreignId()->constrained()`. The `role_user.user_id` column follows `entrust.user_key_type`.

Your existing migration keeps working and does not need to change. The table layout is the same.

### 6. Method signatures are typed

Every trait and contract method now has parameter and return types, and all package files use `declare(strict_types=1)`. If your models **override** a package method, add the matching types, or PHP reports an incompatible declaration. For example:

```php
public function roles(): BelongsToMany
public function permissions(): BelongsToMany
public function hasRole(string|array|null $name, bool $requireAll = false): bool
public function hasPermission(string|array|null $permission, bool $requireAll = false): bool
public function attachRole(mixed $role): static
```

`LaravelEntrustUserInterface::can()` was replaced by `hasPermission()`. If a class implements the interface itself, rename the method.

A few calls are now stricter:

- `attachRole()`, `detachRole()` and `syncRoles()` throw `InvalidArgumentException` for anything that is not a model, an array with an `id` key, or an id.
- `ability()` throws `InvalidArgumentException` with a message when `validate_all` is not a boolean or `return_type` is not `boolean`, `array` or `both`.
- `allPermissions()` returns a re-indexed collection.
- The `laravel-entrust:*` commands return exit codes, and `laravel-entrust:setup` stops at the first command that fails.

### 7. Caching works on every store, per user and per role

In 7.x the cache was used only by stores with tags (Redis, Memcached), and any change cleared the whole `role_user` or `permission_role` tag.

In 8.0 every store caches, including file and database. Each user and role has its own key (`entrust:users:{id}:roles`, `entrust:roles:{id}:permissions`), and changes clear only the affected keys.

- If you used the `file` or `database` store, checks are now cached for `entrust.cache.expiration_time` seconds (60). Changes made through the package are seen at once. Changes made directly to the pivot tables are seen after the cache expires, or after you call `$user->flushCache()` or `$role->flushCache()`.
- If you cleared the cache with `Cache::tags('role_user')->flush()`, call `flushCache()` on the user or role instead, or `php artisan cache:clear`.
- `Helper::remember()` no longer takes a tag: `Helper::remember($key, $callback)`. `Helper::flushCache()` was replaced by `Helper::forget(...$keys)`.

`flushCache()` is now public on users and roles, and `cachedRoles()` is public on users.
