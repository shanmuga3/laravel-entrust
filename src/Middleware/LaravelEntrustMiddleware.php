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

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Redirect;

class LaravelEntrustMiddleware
{
    public const DELIMITER = '|';

    /**
     * Check if the request has authorization to continue.
     *
     * @param  string  $type  roles or permissions
     * @param  string|array<int, string>  $rolesPermissions
     * @param  array<int, string>  $options  [0] guard name
     */
    protected function authorization(string $type, string|array $rolesPermissions, array $options = []): bool
    {
        $guards = ! empty($options[0]) ? $options[0] : Config::get('entrust.defaults.guard');
        $method = $type === 'roles' ? 'hasRole' : 'hasPermission';

        if (! is_array($rolesPermissions)) {
            $rolesPermissions = explode(self::DELIMITER, $rolesPermissions);
        }

        foreach ((array) $guards as $guard) {
            $auth = Auth::guard($guard);

            if (! $auth->guest() && $auth->user()->{$method}($rolesPermissions)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The request is unauthorized: abort, or redirect when configured to.
     *
     * Requests that expect JSON are always aborted.
     */
    protected function unauthorized(): RedirectResponse
    {
        $handling = Config::get('entrust.middleware.handling');

        if ($handling === 'abort' || App::make('request')->expectsJson()) {
            $handler = Config::get('entrust.middleware.handlers.abort', []);
            $defaultMessage = 'User does not have any of the necessary access rights.';

            App::abort($handler['code'] ?? 403, $handler['message'] ?? $defaultMessage);
        }

        $handler = Config::get("entrust.middleware.handlers.{$handling}");

        $redirect = Redirect::to($handler['url']);
        if (! empty($handler['message']['content'])) {
            $redirect->with($handler['message']['key'], $handler['message']['content']);
        }

        return $redirect;
    }
}
