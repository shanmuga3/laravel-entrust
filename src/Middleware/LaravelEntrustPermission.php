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

class LaravelEntrustPermission extends LaravelEntrustMiddleware
{
    /**
     * Handle incoming request.
     *
     * @param  Request  $request
     * @param  string|array  $permissions
     * @param  string  ...$options
     * @return mixed
     */
    public function handle($request, \Closure $next, $permissions, ...$options)
    {
        if (! $this->authorization('permissions', $permissions, $options)) {
            return $this->unauthorized();
        }

        return $next($request);
    }
}
