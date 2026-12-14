<?php

/**
 * This file is part of Laravel Entrust,
 * Handle Role-based Permissions for Laravel.
 *
 * @license     MIT
 * @package     Shanmuga\LaravelEntrust
 * @category    Traits
 * @author      Shanmugarajan
 */

namespace Shanmuga\LaravelEntrust\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Shanmuga\LaravelEntrust\Helpers\Helper;

trait LaravelEntrustRoleTrait
{
    /**
     * Get the role's permissions, cached when the cache store supports tags.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function cachedPermissions()
    {
        return Helper::remember(
            Config::get('entrust.tables.permission_role'),
            'entrust_permissions_for_role_'.$this->getKey(),
            function () {
                return $this->permissions()->get();
            }
        );
    }

    /**
     * Flush the cached permissions of every role, and the cached roles of every user.
     *
     * @return $this
     */
    protected function flushCache()
    {
        Helper::flushCache(
            Config::get('entrust.tables.permission_role'),
            Config::get('entrust.tables.role_user')
        );

        return $this;
    }

    /**
     * Boot the role trait.
     * Attach event listener to remove the many-to-many records when trying to delete.
     * Will NOT delete any records on a soft delete, only on a force delete.
     *
     * @return void
     */
    public static function bootLaravelEntrustRoleTrait()
    {
        static::deleting(function ($role) {
            if (method_exists($role, 'bootSoftDeletes') && ! $role->forceDeleting) {
                return;
            }

            $role->users()->sync([]);
            $role->permissions()->sync([]);
            $role->flushCache();
        });
    }

    /**
     * Many-to-Many relations with the user model.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function users()
    {
        return $this->belongsToMany(
            Config::get('entrust.user_model'),
            Config::get('entrust.tables.role_user'),
            Config::get('entrust.foreign_keys.role'),
            Config::get('entrust.foreign_keys.user')
        );
    }

    /**
     * Many-to-Many relations with the permission model.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function permissions()
    {
        return $this->belongsToMany(
            Config::get('entrust.models.permission'),
            Config::get('entrust.tables.permission_role'),
            Config::get('entrust.foreign_keys.role'),
            Config::get('entrust.foreign_keys.permission')
        );
    }

    /**
     * Checks if the role has a permission by its name.
     *
     * Accepts an array, a pipe separated string, and wildcards such as "*-users".
     *
     * @param  string|array  $name  Permission name or array of permission names.
     * @param  bool  $requireAll  All permissions in the array are required.
     * @return bool
     */
    public function hasPermission($name, $requireAll = false)
    {
        $name = Helper::standardize($name);

        if (is_array($name)) {
            foreach ($name as $permissionName) {
                $hasPermission = $this->hasPermission($permissionName);

                if ($hasPermission && ! $requireAll) {
                    return true;
                } elseif (! $hasPermission && $requireAll) {
                    return false;
                }
            }

            // If we've made it this far and $requireAll is FALSE, then NONE of the permissions were found
            // If we've made it this far and $requireAll is TRUE, then ALL of the permissions were found.
            // Return the value of $requireAll;
            return $requireAll;
        }

        if ($name === null || $name === '') {
            return false;
        }

        foreach ($this->cachedPermissions() as $permission) {
            if (Str::is($name, $permission->name)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Save the inputted permissions.
     *
     * @param  mixed  $permissions
     * @return $this
     */
    public function syncPermissions($permissions)
    {
        if (! empty($permissions)) {
            $this->permissions()->sync($permissions);
        } else {
            $this->permissions()->detach();
        }

        $this->flushCache();

        return $this;
    }

    /**
     * Attach permission to current role.
     *
     * @param  \Illuminate\Database\Eloquent\Model|array|int|string  $permission  A model, an array with an 'id' key, or an id.
     * @return $this
     */
    public function attachPermission($permission)
    {
        $this->permissions()->attach($this->getPermissionId($permission));
        $this->flushCache();

        return $this;
    }

    /**
     * Detach permission from current role.
     *
     * @param  \Illuminate\Database\Eloquent\Model|array|int|string  $permission  A model, an array with an 'id' key, or an id.
     * @return $this
     */
    public function detachPermission($permission)
    {
        $this->permissions()->detach($this->getPermissionId($permission));
        $this->flushCache();

        return $this;
    }

    /**
     * Attach multiple permissions to current role.
     *
     * @param  mixed  $permissions
     * @return $this
     */
    public function attachPermissions($permissions)
    {
        foreach ($permissions as $permission) {
            $this->attachPermission($permission);
        }

        return $this;
    }

    /**
     * Detach multiple permissions from current role
     *
     * @param  mixed  $permissions
     * @return $this
     */
    public function detachPermissions($permissions = null)
    {
        if (! $permissions) {
            $permissions = $this->permissions()->get();
        }

        foreach ($permissions as $permission) {
            $this->detachPermission($permission);
        }

        return $this;
    }

    /**
     * Resolve the id of a permission given as a model, an array with an 'id' key, or an id.
     *
     * @param  mixed  $permission
     * @return int|string
     *
     * @throws \InvalidArgumentException
     */
    protected function getPermissionId($permission)
    {
        if ($permission instanceof Model) {
            return $permission->getKey();
        }

        if (is_array($permission) && isset($permission['id'])) {
            return $permission['id'];
        }

        if (is_int($permission) || (is_string($permission) && ctype_digit($permission))) {
            return (int) $permission;
        }

        throw new InvalidArgumentException(
            'A permission must be a model, an array with an "id" key, or an id.'
        );
    }
}
