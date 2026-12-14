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

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;

class LaravelEntrustAbility extends LaravelEntrustMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Usage: ability:role1|role2,permission1|permission2[,guard[,validateAll]]
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure $next
     * @param string|array $roles
     * @param string|array $permissions
     * @param mixed ...$options  [0] guard name, [1] validate all (true|false)
     * @return mixed
     */
    public function handle($request, \Closure $next, $roles, $permissions, ...$options)
    {
        if (!is_array($roles)) {
            $roles = explode(self::DELIMITER, $roles);
        }

        if (!is_array($permissions)) {
            $permissions = explode(self::DELIMITER, $permissions);
        }

        $guard = !empty($options[0]) ? $options[0] : Config::get('entrust.defaults.guard');
        $validateAll = $options[1] ?? false;

        if (!is_bool($validateAll)) {
            $validateAll = filter_var($validateAll, FILTER_VALIDATE_BOOLEAN);
        }

        foreach ((array) $guard as $one) {
            $auth = Auth::guard($one);

            if (!$auth->guest() && $auth->user()->ability($roles, $permissions, ['validate_all' => $validateAll])) {
                return $next($request);
            }
        }

        return $this->unauthorized();
    }
}
