<?php

/**
 * This file is part of Laravel Entrust,
 * Handle Role-based Permissions for Laravel.
 *
 * @license     MIT
 * @package     Shanmuga\LaravelEntrust
 * @category    Helpers
 * @author      Shanmugarajan
 */

declare(strict_types=1);

namespace Shanmuga\LaravelEntrust\Helpers;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;

class Helper
{
    /**
     * Split a pipe separated string into an array.
     *
     * Arrays are returned as they are. A string without a pipe is returned as it is,
     * or wrapped in an array when $toArray is true.
     *
     * @param  string|array<int, string>|null  $value
     * @return string|array<int, string>|null
     */
    public static function standardize(string|array|null $value, bool $toArray = false): string|array|null
    {
        if ($value === null) {
            return $toArray ? [] : null;
        }

        if (is_array($value) || (! str_contains($value, '|') && ! $toArray)) {
            return $value;
        }

        return explode('|', $value);
    }

    /**
     * Whether roles and permissions are cached.
     */
    public static function cacheEnabled(): bool
    {
        return (bool) Config::get('entrust.cache.enabled', true);
    }

    /**
     * Cache the callback's result under the given key, or run it directly when caching is off.
     *
     * Works with every cache store: no tags are needed.
     *
     * @template TValue
     *
     * @param  Closure(): TValue  $callback
     * @return TValue
     */
    public static function remember(string $key, Closure $callback): mixed
    {
        if (! static::cacheEnabled()) {
            return $callback();
        }

        $ttl = (int) Config::get('entrust.cache.expiration_time', 60);

        return Cache::remember($key, $ttl, $callback);
    }

    /**
     * Forget the given cache keys.
     */
    public static function forget(string ...$keys): void
    {
        if (! static::cacheEnabled()) {
            return;
        }

        foreach ($keys as $key) {
            Cache::forget($key);
        }
    }

    /**
     * The cache key of a user's roles.
     */
    public static function userRolesKey(string $userTable, int|string|null $userId): string
    {
        return "entrust:{$userTable}:{$userId}:roles";
    }

    /**
     * The cache key of a role's permissions.
     */
    public static function rolePermissionsKey(int|string|null $roleId): string
    {
        return 'entrust:'.Config::get('entrust.tables.roles').":{$roleId}:permissions";
    }
}
