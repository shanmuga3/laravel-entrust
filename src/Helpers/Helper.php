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

namespace Shanmuga\LaravelEntrust\Helpers;

use Closure;
use Illuminate\Cache\TaggableStore;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;

class Helper
{
    /**
     * Checks if the string passed contains a pipe '|' and explodes the string to an array.
     *
     * @param  string|array|null  $value
     * @param  bool  $toArray
     * @return string|array|null
     */
    public static function standardize($value, $toArray = false)
    {
        if ($value === null) {
            return $toArray ? [] : null;
        }

        if (is_array($value) || ((strpos($value, '|') === false) && ! $toArray)) {
            return $value;
        }

        return explode('|', $value);
    }

    /**
     * Whether results can be cached: caching is enabled and the store supports tags.
     *
     * @return bool
     */
    public static function cacheEnabled()
    {
        return (bool) Config::get('entrust.cache.enabled', true)
            && Cache::getStore() instanceof TaggableStore;
    }

    /**
     * Cache the callback's result under the given tag, or run it directly if caching is unavailable.
     *
     * @param  string  $tag
     * @param  string  $key
     * @param  \Closure  $callback
     * @return mixed
     */
    public static function remember($tag, $key, Closure $callback)
    {
        if (! static::cacheEnabled()) {
            return $callback();
        }

        $ttl = Config::get('entrust.cache.expiration_time', Config::get('cache.ttl', 60));

        return Cache::tags($tag)->remember($key, $ttl, $callback);
    }

    /**
     * Flush every cached entry under the given tags.
     *
     * @param  string  ...$tags
     * @return void
     */
    public static function flushCache(...$tags)
    {
        if (! Cache::getStore() instanceof TaggableStore) {
            return;
        }

        foreach ($tags as $tag) {
            Cache::tags($tag)->flush();
        }
    }
}
