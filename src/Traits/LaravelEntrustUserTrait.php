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

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Shanmuga\LaravelEntrust\Helpers\Helper;

trait LaravelEntrustUserTrait
{
    /**
     * Boot the user trait.
     *
     * Clears the user's cached roles when the user changes, and removes the user's
     * role assignments on a delete. A soft delete keeps them; a force delete removes them.
     */
    public static function bootLaravelEntrustUserTrait(): void
    {
        $flushCache = function ($user): void {
            $user->flushCache();
        };

        if (method_exists(static::class, 'restored')) {
            static::restored($flushCache);
        }

        static::deleted($flushCache);
        static::saved($flushCache);

        static::deleting(function ($user): void {
            if (method_exists($user, 'isForceDeleting') && ! $user->isForceDeleting()) {
                return;
            }

            $user->roles()->sync([]);
        });
    }

    /**
     * Many-to-Many relations with Role.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Config::get('entrust.models.role'),
            Config::get('entrust.tables.role_user'),
            Config::get('entrust.foreign_keys.user'),
            Config::get('entrust.foreign_keys.role')
        );
    }

    /**
     * Get the user's roles, from the cache when caching is enabled.
     */
    public function cachedRoles(): EloquentCollection
    {
        return Helper::remember($this->rolesCacheKey(), fn () => $this->roles()->get());
    }

    /**
     * The cache key of the user's roles.
     */
    public function rolesCacheKey(): string
    {
        return Helper::userRolesKey($this->getTable(), $this->getKey());
    }

    /**
     * Forget the user's cached roles.
     *
     * @return $this
     */
    public function flushCache(): static
    {
        Helper::forget($this->rolesCacheKey());

        return $this;
    }

    /**
     * Get the names of the user's roles.
     *
     * @return array<int, string>
     */
    public function getRoles(): array
    {
        return $this->cachedRoles()->pluck('name')->all();
    }

    /**
     * Checks if the user has a role by its name.
     *
     * @param  string|array<int, string>|null  $name  A role name, a pipe separated string or an array of names.
     * @param  bool  $requireAll  All roles in the array are required.
     */
    public function hasRole(string|array|null $name, bool $requireAll = false): bool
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

            // None were found when $requireAll is false; all were found when it is true.
            return $requireAll;
        }

        if ($name === null || $name === '') {
            return false;
        }

        foreach ($this->cachedRoles() as $role) {
            if ($role->name === $name) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if the user has a permission by its name.
     *
     * Wildcards such as "*-users" are matched against the permission names.
     *
     * @param  string|array<int, string>|null  $permission  A permission name, a pipe separated string or an array of names.
     * @param  bool  $requireAll  All permissions in the array are required.
     */
    public function hasPermission(string|array|null $permission, bool $requireAll = false): bool
    {
        $permission = Helper::standardize($permission);

        if (is_array($permission)) {
            foreach ($permission as $permissionName) {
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

        if ($permission === null || $permission === '') {
            return false;
        }

        foreach ($this->cachedRoles() as $role) {
            foreach ($role->cachedPermissions() as $rolePermission) {
                if (Str::is($permission, $rolePermission->name)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Alias of hasPermission().
     *
     * @param  string|array<int, string>|null  $permission
     */
    public function isAbleTo(string|array|null $permission, bool $requireAll = false): bool
    {
        return $this->hasPermission($permission, $requireAll);
    }

    /**
     * Checks role(s) and permission(s).
     *
     * @param  string|array<int, string>  $roles  An array of roles or a comma separated string.
     * @param  string|array<int, string>  $permissions  An array of permissions or a comma separated string.
     * @param  array<string, mixed>  $options  validate_all (true|false), return_type (boolean|array|both)
     * @return bool|array<mixed>
     *
     * @throws InvalidArgumentException
     */
    public function ability(string|array $roles, string|array $permissions, array $options = []): bool|array
    {
        if (! is_array($roles)) {
            $roles = explode(',', $roles);
        }

        if (! is_array($permissions)) {
            $permissions = explode(',', $permissions);
        }

        $validateAll = $options['validate_all'] ?? false;
        if (! is_bool($validateAll)) {
            throw new InvalidArgumentException('The validate_all option must be a boolean.');
        }

        $returnType = $options['return_type'] ?? 'boolean';
        if (! in_array($returnType, ['boolean', 'array', 'both'], true)) {
            throw new InvalidArgumentException('The return_type option must be boolean, array or both.');
        }

        $checkedRoles = [];
        foreach ($roles as $role) {
            $checkedRoles[$role] = $this->hasRole($role);
        }

        $checkedPermissions = [];
        foreach ($permissions as $permission) {
            $checkedPermissions[$permission] = $this->hasPermission($permission);
        }

        $checks = array_merge(array_values($checkedRoles), array_values($checkedPermissions));
        $result = $validateAll
            ? ! in_array(false, $checks, true)
            : in_array(true, $checks, true);

        $details = ['roles' => $checkedRoles, 'permissions' => $checkedPermissions];

        return match ($returnType) {
            'boolean' => $result,
            'array' => $details,
            default => [$result, $details],
        };
    }

    /**
     * Attach a role to the user.
     *
     * @param  Model|array{id: int|string}|int|string  $role  A role model, an array with an 'id' key, or an id.
     * @return $this
     */
    public function attachRole(mixed $role): static
    {
        $this->roles()->attach($this->getRoleId($role));
        $this->flushCache();

        return $this;
    }

    /**
     * Detach a role from the user.
     *
     * @param  Model|array{id: int|string}|int|string  $role  A role model, an array with an 'id' key, or an id.
     * @return $this
     */
    public function detachRole(mixed $role): static
    {
        $this->roles()->detach($this->getRoleId($role));
        $this->flushCache();

        return $this;
    }

    /**
     * Attach multiple roles to the user.
     *
     * @param  iterable<mixed>  $roles
     * @return $this
     */
    public function attachRoles(iterable $roles = []): static
    {
        foreach ($roles as $role) {
            $this->attachRole($role);
        }

        return $this;
    }

    /**
     * Detach multiple roles from the user; every role when none are given.
     *
     * @param  iterable<mixed>|null  $roles
     * @return $this
     */
    public function detachRoles(?iterable $roles = null): static
    {
        if ($roles === null || $roles === []) {
            $roles = $this->roles()->get();
        }

        foreach ($roles as $role) {
            $this->detachRole($role);
        }

        return $this;
    }

    /**
     * Sync the user's roles to exactly the given roles, then forget the cached roles.
     *
     * Called without arguments it only forgets the cached roles.
     *
     * @param  iterable<mixed>|null  $roles  Role models, arrays with an 'id' key, or ids.
     * @return $this
     */
    public function syncRoles(?iterable $roles = null): static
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
     * @throws InvalidArgumentException
     */
    protected function getRoleId(mixed $role): int|string
    {
        if ($role instanceof Model) {
            return $role->getKey();
        }

        if (is_array($role) && isset($role['id'])) {
            return $role['id'];
        }

        if (is_int($role) || is_string($role)) {
            return $role;
        }

        throw new InvalidArgumentException('A role must be a model, an array with an "id" key, or an id.');
    }

    /**
     * Return all the user's permissions, without duplicates.
     *
     * @return Collection<int, Model>
     */
    public function allPermissions(): Collection
    {
        return $this->roles()->with('permissions')->get()
            ->flatMap(fn ($role) => $role->permissions)
            ->unique('name')
            ->values();
    }

    /**
     * Filter users by the name of a role.
     */
    public function scopeWithRole(Builder $query, string $role): Builder
    {
        return $query->whereHas('roles', function (Builder $query) use ($role) {
            $query->where('name', $role);
        });
    }

    /**
     * Split a pipe separated string into an array.
     *
     * @param  string|array<int, string>|null  $value
     * @return string|array<int, string>|null
     */
    public function standardize(string|array|null $value, bool $toArray = false): string|array|null
    {
        return Helper::standardize($value, $toArray);
    }

    /**
     * Checks if the user owns the thing.
     *
     * The thing's foreign key defaults to the snake case name of the user model
     * followed by "_id", for example "user_id".
     */
    public function owns(object $thing, ?string $foreignKeyName = null): bool
    {
        $foreignKeyName = $foreignKeyName ?: Str::snake(class_basename($this)).'_id';

        return $thing->{$foreignKeyName} == $this->getKey();
    }

    /**
     * Checks if the user has some role and owns the thing.
     *
     * @param  string|array<int, string>  $role
     * @param  array{requireAll?: bool, foreignKeyName?: string|null}  $options
     */
    public function hasRoleAndOwns(string|array $role, object $thing, array $options = []): bool
    {
        $options = $this->checkOwnsOptions($options);

        return $this->hasRole($role, $options['requireAll'])
            && $this->owns($thing, $options['foreignKeyName']);
    }

    /**
     * Checks if the user has some permission and owns the thing.
     *
     * @param  string|array<int, string>  $permission
     * @param  array{requireAll?: bool, foreignKeyName?: string|null}  $options
     */
    public function canAndOwns(string|array $permission, object $thing, array $options = []): bool
    {
        $options = $this->checkOwnsOptions($options);

        return $this->hasPermission($permission, $options['requireAll'])
            && $this->owns($thing, $options['foreignKeyName']);
    }

    /**
     * Validate and fill the defaults of the options for hasRoleAndOwns and canAndOwns.
     *
     * @param  array<string, mixed>  $options
     * @return array{requireAll: bool, foreignKeyName: string|null}
     *
     * @throws InvalidArgumentException
     */
    protected function checkOwnsOptions(array $options): array
    {
        $options = array_merge(['requireAll' => false, 'foreignKeyName' => null], $options);

        if (! is_bool($options['requireAll'])) {
            throw new InvalidArgumentException('The requireAll option must be a boolean.');
        }

        return $options;
    }
}
