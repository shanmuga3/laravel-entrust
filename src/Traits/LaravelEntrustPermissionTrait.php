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

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Config;
use Shanmuga\LaravelEntrust\Helpers\Helper;

trait LaravelEntrustPermissionTrait
{
    /**
     * Boot the permission trait.
     * Attach event listener to remove the many-to-many records when trying to delete.
     * Will NOT delete any records on a soft delete, only on a force delete.
     *
     * @return void
     */
    public static function bootLaravelEntrustPermissionTrait()
    {
        static::deleting(function ($permission) {
            if (method_exists($permission, 'bootSoftDeletes') && ! $permission->forceDeleting) {
                return;
            }

            $permission->roles()->sync([]);

            Helper::flushCache(Config::get('entrust.tables.permission_role'));
        });
    }

    /**
     * Many-to-Many relations with role model.
     *
     * @return BelongsToMany
     */
    public function roles()
    {
        return $this->belongsToMany(
            Config::get('entrust.models.role'),
            Config::get('entrust.tables.permission_role'),
            Config::get('entrust.foreign_keys.permission'),
            Config::get('entrust.foreign_keys.role')
        );
    }
}
