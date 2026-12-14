<?php

/**
 * This file is part of Laravel Entrust,
 * Handle Role-based Permissions for Laravel.
 *
 * @license     MIT
 * @package     Shanmuga\LaravelEntrust
 * @category    Class
 * @author      Shanmugarajan
 */

namespace Shanmuga\LaravelEntrust;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Application;

class LaravelEntrust
{
    /**
     * Laravel application.
     *
     * @var Application
     */
    public $app;

    /**
     * Create a new confide instance.
     *
     * @param  Application  $app
     * @return void
     */
    public function __construct($app)
    {
        $this->app = $app;
    }

    /**
     * Checks if the current user has a role by its name.
     *
     * @param  string  $role  Role name.
     * @return bool
     */
    public function hasRole($role, $requireAll = false)
    {
        if ($user = $this->user()) {
            return $user->hasRole($role, $requireAll);
        }

        return false;
    }

    /**
     * Check if the current user has a permission by its name.
     *
     * @param  string  $permission  Permission string.
     * @return bool
     */
    public function can($permission, $requireAll = false)
    {
        if ($user = $this->user()) {
            return $user->hasPermission($permission, $requireAll);
        }

        return false;
    }

    /**
     * Check if the current user has a role or permission by its name.
     *
     * @param  array|string  $roles  The role(s) needed.
     * @param  array|string  $permissions  The permission(s) needed.
     * @param  array  $options  The Options.
     * @return bool
     */
    public function ability($roles, $permissions, $options = [])
    {
        if ($user = $this->user()) {
            return $user->ability($roles, $permissions, $options);
        }

        return false;
    }

    /**
     * Checks if the user owns the thing.
     *
     * @param  object  $thing
     * @param  string  $foreignKeyName
     * @return bool
     */
    public function owns($thing, $foreignKeyName = null)
    {
        if ($user = $this->user()) {
            return $user->owns($thing, $foreignKeyName);
        }

        return false;
    }

    /**
     * Checks if the user has some role and if he owns the thing.
     *
     * @param  string|array  $role
     * @param  object  $thing
     * @param  array  $options
     * @return bool
     */
    public function hasRoleAndOwns($role, $thing, $options = [])
    {
        if ($user = $this->user()) {
            return $user->hasRoleAndOwns($role, $thing, $options);
        }

        return false;
    }

    /**
     * Checks if the user can do something and if he owns the thing.
     *
     * @param  string|array  $permission
     * @param  object  $thing
     * @param  array  $options
     * @return bool
     */
    public function canAndOwns($permission, $thing, $options = [])
    {
        if ($user = $this->user()) {
            return $user->canAndOwns($permission, $thing, $options);
        }

        return false;
    }

    /**
     * Get the currently authenticated user or null.
     *
     * @param  string|null  $guard  The guard to use; the default guard when null.
     * @return Authenticatable|null
     */
    public function user($guard = null)
    {
        return $this->app['auth']->guard($guard)->user();
    }
}
