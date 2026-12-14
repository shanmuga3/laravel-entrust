<?php

/**
 * This file is part of Laravel Entrust,
 * Handle Role-based Permissions for Laravel.
 *
 * @license     MIT
 * @package     Shanmuga\LaravelEntrust
 * @category    Contracts
 * @author      Shanmugarajan
 */

namespace Shanmuga\LaravelEntrust\Contracts;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

interface LaravelEntrustRoleInterface
{
    /**
     * Many-to-Many relations with the permission model.
     *
     * @return BelongsToMany
     */
    public function permissions();

    /**
     * Checks if the role has a permission by its name.
     *
     * @param  string|array  $permission  Permission name or array of permission names.
     * @param  bool  $requireAll  All permissions in the array are required.
     * @return bool
     */
    public function hasPermission($permission, $requireAll);

    /**
     * Save the inputted permissions.
     *
     * @param  mixed  $permissions
     * @return static
     */
    public function syncPermissions($permissions);

    /**
     * Attach permission to current role.
     *
     * @param  object|array  $permission
     * @return static
     */
    public function attachPermission($permission);

    /**
     * Detach permission from current role.
     *
     * @param  object|array  $permission
     * @return static
     */
    public function detachPermission($permission);

    /**
     * Attach multiple permissions to current role.
     *
     * @param  mixed  $permissions
     * @return static
     */
    public function attachPermissions($permissions);

    /**
     * Detach multiple permissions from current role
     *
     * @param  mixed  $permissions
     * @return static
     */
    public function detachPermissions($permissions);
}
