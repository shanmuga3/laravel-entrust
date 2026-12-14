<?php

/**
 * This file is part of Laravel Entrust,
 * Handle Role-based Permissions for Laravel.
 *
 * @license     MIT
 * @package     Shanmuga\LaravelEntrust
 * @category    Facades
 * @author      Shanmugarajan
 */

declare(strict_types=1);

namespace Shanmuga\LaravelEntrust\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static bool|array ability(array|string $roles, array|string $permissions, array $options = [])
 * @method static bool can(string|array $permission, bool $requireAll = false)
 * @method static bool canAndOwns(string|array $permission, object $thing, array $options = [])
 * @method static bool hasRole(string|array $role, bool $requireAll = false)
 * @method static bool hasRoleAndOwns(string|array $role, object $thing, array $options = [])
 * @method static bool owns(object $thing, string|null $foreignKeyName = null)
 * @method static \Illuminate\Contracts\Auth\Authenticatable|null user(string|null $guard = null)
 */
class LaravelEntrustFacade extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'laravel_entrust';
    }
}
