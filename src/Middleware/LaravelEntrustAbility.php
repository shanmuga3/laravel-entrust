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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;

class LaravelEntrustAbility extends LaravelEntrustMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Usage: ability:role1|role2,permission1|permission2[,guard[,validateAll]]
     *
     * @param  string|array<int, string>  $roles
     * @param  string|array<int, string>  $permissions
     * @param  string  ...$options  [0] guard name, [1] validate all (true|false)
     */
    public function handle(Request $request, Closure $next, string|array $roles, string|array $permissions, string ...$options): mixed
    {
        if (! is_array($roles)) {
            $roles = explode(self::DELIMITER, $roles);
        }

        if (! is_array($permissions)) {
            $permissions = explode(self::DELIMITER, $permissions);
        }

        $guards = ! empty($options[0]) ? $options[0] : Config::get('entrust.defaults.guard');
        $validateAll = filter_var($options[1] ?? false, FILTER_VALIDATE_BOOLEAN);

        foreach ((array) $guards as $guard) {
            $auth = Auth::guard($guard);

            if (! $auth->guest() && $auth->user()->ability($roles, $permissions, ['validate_all' => $validateAll])) {
                return $next($request);
            }
        }

        return $this->unauthorized();
    }
}
