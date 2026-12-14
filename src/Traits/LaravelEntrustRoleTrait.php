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

declare(strict_types=1);

namespace Shanmuga\LaravelEntrust\Traits;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Shanmuga\LaravelEntrust\Helpers\Helper;

trait LaravelEntrustRoleTrait
{
    /**
     * Boot the role trait.
     *
     * A saved role clears the cached roles of its users, so a renamed role is seen at once.
     * A deleted role loses its user and permission assignments. A soft delete keeps them;
     * a force delete removes them.
     */
    public static function bootLaravelEntrustRoleTrait(): void
    {
        static::saved(function ($role): void {
            $role->flushUsersCache();
        });

        static::deleting(function ($role): void {
            if (method_exists($role, 'isForceDeleting') && ! $role->isForceDeleting()) {
                return;
            }

            $role->flushUsersCache();
            $role->users()->sync([]);
            $role->permissions()->sync([]);
            $role->flushCache();
        });
    }

    /**
     * Many-to-Many relations with the user model.
     */
    public function users(): BelongsToMany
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
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Config::get('entrust.models.permission'),
            Config::get('entrust.tables.permission_role'),
            Config::get('entrust.foreign_keys.role'),
            Config::get('entrust.foreign_keys.permission')
        );
    }

    /**
     * Get the role's permissions, from the cache when caching is enabled.
     */
    public function cachedPermissions(): Collection
    {
        return Helper::remember(
            Helper::rolePermissionsKey($this->getKey()),
            fn () => $this->permissions()->get()
        );
    }

    /**
     * Forget the role's cached permissions.
     *
     * @return $this
     */
    public function flushCache(): static
    {
        Helper::forget(Helper::rolePermissionsKey($this->getKey()));

        return $this;
    }

    /**
     * Forget the cached roles of every user that has this role.
     *
     * @return $this
     */
    public function flushUsersCache(): static
    {
        if (! Helper::cacheEnabled()) {
            return $this;
        }

        $relation = $this->users();
        $userTable = $relation->getRelated()->getTable();

        $keys = $relation->pluck($relation->getQualifiedRelatedKeyName())
            ->map(fn ($id) => Helper::userRolesKey($userTable, $id))
            ->all();

        Helper::forget(...$keys);

        return $this;
    }

    /**
     * Checks if the role has a permission by its name.
     *
     * Accepts an array, a pipe separated string, and wildcards such as "*-users".
     *
     * @param  string|array<int, string>|null  $name  A permission name, a pipe separated string or an array of names.
     * @param  bool  $requireAll  All permissions in the array are required.
     */
    public function hasPermission(string|array|null $name, bool $requireAll = false): bool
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

            // None were found when $requireAll is false; all were found when it is true.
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
     * Sync the role's permissions to exactly the given permissions; none when empty.
     *
     * @param  mixed  $permissions  Anything BelongsToMany::sync() accepts.
     * @return $this
     */
    public function syncPermissions(mixed $permissions): static
    {
        if (! empty($permissions)) {
            $this->permissions()->sync($permissions);
        } else {
            $this->permissions()->detach();
        }

        return $this->flushCache();
    }

    /**
     * Attach a permission to the role.
     *
     * @param  Model|array{id: int|string}|int|string  $permission  A model, an array with an 'id' key, or an id.
     * @return $this
     */
    public function attachPermission(mixed $permission): static
    {
        $this->permissions()->attach($this->getPermissionId($permission));

        return $this->flushCache();
    }

    /**
     * Detach a permission from the role.
     *
     * @param  Model|array{id: int|string}|int|string  $permission  A model, an array with an 'id' key, or an id.
     * @return $this
     */
    public function detachPermission(mixed $permission): static
    {
        $this->permissions()->detach($this->getPermissionId($permission));

        return $this->flushCache();
    }

    /**
     * Attach multiple permissions to the role.
     *
     * @param  iterable<mixed>  $permissions
     * @return $this
     */
    public function attachPermissions(iterable $permissions): static
    {
        foreach ($permissions as $permission) {
            $this->attachPermission($permission);
        }

        return $this;
    }

    /**
     * Detach multiple permissions from the role; every permission when none are given.
     *
     * @param  iterable<mixed>|null  $permissions
     * @return $this
     */
    public function detachPermissions(?iterable $permissions = null): static
    {
        if ($permissions === null || $permissions === []) {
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
     * @throws InvalidArgumentException
     */
    protected function getPermissionId(mixed $permission): int|string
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
