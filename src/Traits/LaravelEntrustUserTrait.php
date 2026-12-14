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

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Shanmuga\LaravelEntrust\Helpers\Helper;

trait LaravelEntrustUserTrait
{
    /**
     * Get the user's roles, cached when the cache store supports tags.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    protected function cachedRoles()
    {
        return Helper::remember(
            Config::get('entrust.tables.role_user'),
            'entrust_roles_for_user_'.$this->getKey(),
            function () {
                return $this->roles()->get();
            }
        );
    }

    /**
     * Flush the cached roles of every user.
     *
     * @return $this
     */
    protected function flushCache()
    {
        Helper::flushCache(Config::get('entrust.tables.role_user'));

        return $this;
    }

    /**
     * Boot the user trait.
     * Attach event listener to remove the many-to-many records when trying to delete.
     * Will NOT delete any records on a soft delete, only on a force delete.
     *
     * @return void
     */
    public static function bootLaravelEntrustUserTrait()
    {
        $flushCache = function ($user) {
            $user->flushCache();
        };

        // If the user doesn't use SoftDeletes.
        if (method_exists(static::class, 'restored')) {
            static::restored($flushCache);
        }

        static::deleted($flushCache);
        static::saved($flushCache);

        static::deleting(function ($user) {
            if (method_exists($user, 'bootSoftDeletes') && ! $user->forceDeleting) {
                return;
            }

            $user->roles()->sync([]);
        });
    }

    /**
     * Many-to-Many relations with Role.
     *
     * @return BelongsToMany
     */
    public function roles()
    {
        return $this->belongsToMany(
            Config::get('entrust.models.role'),
            Config::get('entrust.tables.role_user'),
            Config::get('entrust.foreign_keys.user'),
            Config::get('entrust.foreign_keys.role')
        );
    }

    /**
     * Get the names of the user's roles.
     *
     * @return array<int, string>
     */
    public function getRoles()
    {
        return $this->cachedRoles()->pluck('name')->all();
    }

    /**
     * Checks if the user has a role by its name.
     *
     * @param  string|array|null  $name  Role name or array of role names.
     * @param  bool  $requireAll  All roles in the array are required.
     * @return bool
     */
    public function hasRole($name, $requireAll = false)
    {
        $name = Helper::standardize($name);

        if (is_array($name)) {
            foreach ($name as $roleName) {
                $hasRole = $this->hasRole($roleName);

                if ($hasRole && ! $requireAll) {
                    return true;
                } elseif (! $hasRole && $requireAll) {
                    return false;
                }
            }

            // If we've made it this far and $requireAll is FALSE, then NONE of the roles were found
            // If we've made it this far and $requireAll is TRUE, then ALL of the roles were found.
            // Return the value of $requireAll;
            return $requireAll;
        } elseif ($name !== null && $name !== '') {
            foreach ($this->cachedRoles() as $role) {
                if ($role->name == $name) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Check if user has a permission by its name.
     *
     * @param  string|array|null  $permission  Permission string or array of permissions.
     * @param  bool  $requireAll  All permissions in the array are required.
     * @return bool
     */
    public function hasPermission($permission, $requireAll = false)
    {
        $permission = $this->standardize($permission);
        if (is_array($permission)) {
            foreach ($permission as $permName) {
                $hasPerm = $this->hasPermission($permName);

                if ($hasPerm && ! $requireAll) {
                    return true;
                } elseif (! $hasPerm && $requireAll) {
                    return false;
                }
            }

            // If we've made it this far and $requireAll is FALSE, then NONE of the perms were found
            // If we've made it this far and $requireAll is TRUE, then ALL of the perms were found.
            // Return the value of $requireAll;
            return $requireAll;
        } elseif ($permission !== null && $permission !== '') {
            foreach ($this->cachedRoles() as $role) {
                // Validate against the Permission table
                foreach ($role->cachedPermissions() as $perm) {
                    if (Str::is($permission, $perm->name)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Check if user has a permission by its name.
     *
     * @param  string|array  $permission  Permission string or array of permissions.
     * @param  bool  $requireAll  All permissions in the array are required.
     *
     * @return bool
     */
    public function can($permission, $requireAll = false)
    {
        return $this->hasPermission($permission, $requireAll);
    }

    /**
     * Check if user has a permission by its name.
     *
     * @param  string|array  $permission  Permission string or array of permissions.
     * @param  bool  $requireAll  All permissions in the array are required.
     * @return bool
     */
    public function isAbleTo($permission, $requireAll = false)
    {
        return $this->hasPermission($permission, $requireAll);
    }

    /**
     * Checks role(s) and permission(s).
     *
     * @param  string|array  $roles  Array of roles or comma separated string
     * @param  string|array  $permissions  Array of permissions or comma separated string.
     * @param  array  $options  validate_all (true|false) or return_type (boolean|array|both)
     *
     *
     * @return array|bool
     * @throws InvalidArgumentException
     */
    public function ability($roles, $permissions, $options = [])
    {
        // Convert string to array if that's what is passed in.
        if (! is_array($roles)) {
            $roles = explode(',', $roles);
        }
        if (! is_array($permissions)) {
            $permissions = explode(',', $permissions);
        }

        // Set up default values and validate options.
        if (! isset($options['validate_all'])) {
            $options['validate_all'] = false;
        } else {
            if ($options['validate_all'] !== true && $options['validate_all'] !== false) {
                throw new InvalidArgumentException;
            }
        }

        if (! isset($options['return_type'])) {
            $options['return_type'] = 'boolean';
        } else {
            if ($options['return_type'] != 'boolean' &&
                $options['return_type'] != 'array' &&
                $options['return_type'] != 'both') {
                throw new InvalidArgumentException;
            }
        }

        // Loop through roles and permissions and check each.
        $checkedRoles = [];
        $checkedPermissions = [];
        foreach ($roles as $role) {
            $checkedRoles[$role] = $this->hasRole($role);
        }

        foreach ($permissions as $permission) {
            $checkedPermissions[$permission] = $this->can($permission);
        }

        // If validate all and there is a false in either
        // Check that if validate all, then there should not be any false.
        // Check that if not validate all, there must be at least one true.
        if (($options['validate_all'] && ! (in_array(false, $checkedRoles) || in_array(false, $checkedPermissions))) ||
            (! $options['validate_all'] && (in_array(true, $checkedRoles) || in_array(true, $checkedPermissions)))) {
            $validateAll = true;
        } else {
            $validateAll = false;
        }

        // Return based on option
        if ($options['return_type'] == 'boolean') {
            return $validateAll;
        } elseif ($options['return_type'] == 'array') {
            return ['roles' => $checkedRoles, 'permissions' => $checkedPermissions];
        } else {
            return [$validateAll, ['roles' => $checkedRoles, 'permissions' => $checkedPermissions]];
        }
    }

    /**
     * Alias to eloquent many-to-many relation's attach() method.
     *
     * @param  mixed  $role  A Role model, an array with an 'id' key, or an id.
     * @return static
     */
    public function attachRole($role)
    {
        $this->roles()->attach($this->getRoleId($role));
        $this->flushCache();

        return $this;
    }

    /**
     * Alias to eloquent many-to-many relation's detach() method.
     *
     * @param  mixed  $role
     * @return static
     */
    public function detachRole($role)
    {
        $this->roles()->detach($this->getRoleId($role));
        $this->flushCache();

        return $this;
    }

    /**
     * Attach multiple roles to a user.
     *
     * @param  mixed  $roles
     * @return static
     */
    public function attachRoles($roles = [])
    {
        foreach ($roles as $role) {
            $this->attachRole($role);
        }

        return $this;
    }

    /**
     * Detach multiple roles from a user.
     *
     * @param  mixed  $roles
     * @return static
     */
    public function detachRoles($roles = [])
    {
        if (empty($roles)) {
            $roles = $this->roles()->get();
        }

        foreach ($roles as $role) {
            $this->detachRole($role);
        }

        return $this;
    }

    /**
     * Sync the user's roles to exactly the given roles, then flush the cached roles.
     *
     * Called without arguments it only flushes the cached roles, as in 7.0.
     *
     * @param  iterable|null  $roles  Role models, arrays with an 'id' key, or ids.
     * @return static
     */
    public function syncRoles($roles = null)
    {
        if ($roles !== null) {
            $ids = [];

            foreach ($roles as $role) {
                $ids[] = $this->getRoleId($role);
            }

            $this->roles()->sync($ids);
        }

        $this->flushCache();

        return $this;
    }

    /**
     * Resolve the id of a role given as a model, an array with an 'id' key, or an id.
     *
     * @param  mixed  $role
     * @return mixed
     */
    protected function getRoleId($role)
    {
        if (is_object($role)) {
            return $role->getKey();
        }

        if (is_array($role)) {
            return $role['id'];
        }

        return $role;
    }

    /**
     * Return all the user permissions.
     *
     * @return Collection|static
     */
    public function allPermissions()
    {
        $roles = $this->roles()->with('permissions')->get();

        $permissions = $roles->flatMap(function ($role) {
            return $role->permissions;
        });

        return $permissions->unique('name');
    }

    /**
     *Filtering users according to their role
     *
     * @param  Builder  $query
     * @param  string  $role
     * @return Builder
     */
    public function scopeWithRole($query, $role)
    {
        return $query->whereHas('roles', function ($query) use ($role) {
            $query->where('name', $role);
        });
    }

    /**
     * Checks if the string passed contains a pipe '|' and explodes the string to an array.
     * @param  string|array  $value
     * @return string|array
     */
    public function standardize($value, $toArray = false)
    {
        return Helper::standardize($value, $toArray);
    }

    /**
     * Checks if the user owns the thing.
     *
     * The thing's foreign key defaults to the snake case name of the user model
     * followed by "_id", for example "user_id".
     *
     * @param  object  $thing
     * @param  string|null  $foreignKeyName
     * @return bool
     */
    public function owns($thing, $foreignKeyName = null)
    {
        $foreignKeyName = $foreignKeyName ?: Str::snake(class_basename($this)).'_id';

        return $thing->{$foreignKeyName} == $this->getKey();
    }

    /**
     * Checks if the user has some role and owns the thing.
     *
     * @param  string|array  $role
     * @param  object  $thing
     * @param  array  $options  requireAll (bool), foreignKeyName (string|null)
     * @return bool
     */
    public function hasRoleAndOwns($role, $thing, $options = [])
    {
        $options = $this->checkOwnsOptions($options);

        return $this->hasRole($role, $options['requireAll'])
            && $this->owns($thing, $options['foreignKeyName']);
    }

    /**
     * Checks if the user has some permission and owns the thing.
     *
     * @param  string|array  $permission
     * @param  object  $thing
     * @param  array  $options  requireAll (bool), foreignKeyName (string|null)
     * @return bool
     */
    public function canAndOwns($permission, $thing, $options = [])
    {
        $options = $this->checkOwnsOptions($options);

        return $this->hasPermission($permission, $options['requireAll'])
            && $this->owns($thing, $options['foreignKeyName']);
    }

    /**
     * Validate and fill the defaults of the options for hasRoleAndOwns and canAndOwns.
     *
     * @param  array  $options
     * @return array
     *
     * @throws InvalidArgumentException
     */
    protected function checkOwnsOptions($options)
    {
        $options = array_merge(['requireAll' => false, 'foreignKeyName' => null], $options);

        if (! is_bool($options['requireAll'])) {
            throw new InvalidArgumentException('The requireAll option must be a boolean.');
        }

        return $options;
    }
}
