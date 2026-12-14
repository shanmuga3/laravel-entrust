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

declare(strict_types=1);

namespace Shanmuga\LaravelEntrust\Middleware;

use Closure;
use Illuminate\Http\Request;

class LaravelEntrustRole extends LaravelEntrustMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Usage: role:admin|editor[,guard]
     *
     * @param  string|array<int, string>  $roles
     */
    public function handle(Request $request, Closure $next, string|array $roles, string ...$options): mixed
    {
        if (! $this->authorization('roles', $roles, $options)) {
            return $this->unauthorized();
        }

        return $next($request);
    }
}
