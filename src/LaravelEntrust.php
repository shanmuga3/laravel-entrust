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

declare(strict_types=1);

namespace Shanmuga\LaravelEntrust;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Foundation\Application;

/**
 * Checks for the currently authenticated user, used by the facade and the Blade directives.
 *
 * Every check returns false when no user is signed in.
 */
class LaravelEntrust
{
    public function __construct(public Application $app) {}

    /**
     * Checks if the current user has a role by its name.
     *
     * @param  string|array<int, string>  $role
     */
    public function hasRole(string|array $role, bool $requireAll = false): bool
    {
        return (bool) $this->user()?->hasRole($role, $requireAll);
    }

    /**
     * Check if the current user has a permission by its name.
     *
     * @param  string|array<int, string>  $permission
     */
    public function can(string|array $permission, bool $requireAll = false): bool
    {
        return (bool) $this->user()?->hasPermission($permission, $requireAll);
    }

    /**
     * Check if the current user has a role or permission by its name.
     *
     * @param  string|array<int, string>  $roles
     * @param  string|array<int, string>  $permissions
     * @param  array{validate_all?: bool, return_type?: string}  $options
     * @return bool|array<mixed>
     */
    public function ability(string|array $roles, string|array $permissions, array $options = []): bool|array
    {
        return $this->user()?->ability($roles, $permissions, $options) ?? false;
    }

    /**
     * Checks if the current user owns the thing.
     */
    public function owns(object $thing, ?string $foreignKeyName = null): bool
    {
        return (bool) $this->user()?->owns($thing, $foreignKeyName);
    }

    /**
     * Checks if the current user has some role and owns the thing.
     *
     * @param  string|array<int, string>  $role
     * @param  array{requireAll?: bool, foreignKeyName?: string|null}  $options
     */
    public function hasRoleAndOwns(string|array $role, object $thing, array $options = []): bool
    {
        return (bool) $this->user()?->hasRoleAndOwns($role, $thing, $options);
    }

    /**
     * Checks if the current user has some permission and owns the thing.
     *
     * @param  string|array<int, string>  $permission
     * @param  array{requireAll?: bool, foreignKeyName?: string|null}  $options
     */
    public function canAndOwns(string|array $permission, object $thing, array $options = []): bool
    {
        return (bool) $this->user()?->canAndOwns($permission, $thing, $options);
    }

    /**
     * Get the currently authenticated user or null.
     *
     * @param  string|null  $guard  The guard to use; the default guard when null.
     */
    public function user(?string $guard = null): ?Authenticatable
    {
        return $this->app['auth']->guard($guard)->user();
    }
}
