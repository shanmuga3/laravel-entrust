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

class LaravelEntrustPermission extends LaravelEntrustMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Usage: permission:create-post|edit-post[,guard]
     *
     * @param  string|array<int, string>  $permissions
     */
    public function handle(Request $request, Closure $next, string|array $permissions, string ...$options): mixed
    {
        if (! $this->authorization('permissions', $permissions, $options)) {
            return $this->unauthorized();
        }

        return $next($request);
    }
}
