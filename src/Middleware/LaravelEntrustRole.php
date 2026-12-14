<?php

/**
 * This file is part of Laravel Entrust,
 * Handle Role-based Permissions for Laravel.
 *
 * @license     MIT
 * @package     Shanmuga\LaravelEntrust
 * @category    Middleware
 * @author      Shanmugarajan
 */

namespace Shanmuga\LaravelEntrust\Middleware;

use Illuminate\Http\Request;

class LaravelEntrustRole extends LaravelEntrustMiddleware
{
    /**
     * Handle incoming request.
     *
     * @param  Request  $request
     * @param  string|array  $roles
     * @param  string  ...$options
     * @return mixed
     */
    public function handle($request, \Closure $next, $roles, ...$options)
    {
        if (! is_array($roles)) {
            $roles = explode(self::DELIMITER, $roles);
        }

        if (! $this->authorization('roles', $roles, $options)) {
            return $this->unauthorized();
        }

        return $next($request);
    }
}
