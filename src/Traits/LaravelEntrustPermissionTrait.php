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

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Config;
use Shanmuga\LaravelEntrust\Helpers\Helper;

trait LaravelEntrustPermissionTrait
{
    /**
     * Boot the permission trait.
     *
     * A saved permission clears the cached permissions of its roles, so a renamed
     * permission is seen at once. A deleted permission is removed from its roles.
     * A soft delete keeps the assignments; a force delete removes them.
     */
    public static function bootLaravelEntrustPermissionTrait(): void
    {
        static::saved(function ($permission): void {
            $permission->flushRolesCache();
        });

        static::deleting(function ($permission): void {
            if (method_exists($permission, 'isForceDeleting') && ! $permission->isForceDeleting()) {
                return;
            }

            $permission->flushRolesCache();
            $permission->roles()->sync([]);
        });
    }

    /**
     * Many-to-Many relations with role model.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Config::get('entrust.models.role'),
            Config::get('entrust.tables.permission_role'),
            Config::get('entrust.foreign_keys.permission'),
            Config::get('entrust.foreign_keys.role')
        );
    }

    /**
     * Forget the cached permissions of every role that has this permission.
     *
     * @return $this
     */
    public function flushRolesCache(): static
    {
        if (! Helper::cacheEnabled()) {
            return $this;
        }

        $relation = $this->roles();

        $keys = $relation->pluck($relation->getQualifiedRelatedKeyName())
            ->map(fn ($id) => Helper::rolePermissionsKey($id))
            ->all();

        Helper::forget(...$keys);

        return $this;
    }
}
