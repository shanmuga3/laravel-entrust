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

declare(strict_types=1);

namespace Shanmuga\LaravelEntrust\Contracts;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

interface LaravelEntrustRoleInterface
{
    /**
     * Many-to-Many relations with the permission model.
     */
    public function permissions(): BelongsToMany;

    /**
     * Checks if the role has a permission by its name.
     *
     * @param  string|array<int, string>|null  $name  A permission name, a pipe separated string or an array of names.
     * @param  bool  $requireAll  All permissions in the array are required.
     */
    public function hasPermission(string|array|null $name, bool $requireAll = false): bool;

    /**
     * Sync the role's permissions to exactly the given permissions.
     */
    public function syncPermissions(mixed $permissions): static;

    /**
     * Attach a permission to the role.
     */
    public function attachPermission(mixed $permission): static;

    /**
     * Detach a permission from the role.
     */
    public function detachPermission(mixed $permission): static;

    /**
     * Attach multiple permissions to the role.
     *
     * @param  iterable<mixed>  $permissions
     */
    public function attachPermissions(iterable $permissions): static;

    /**
     * Detach multiple permissions from the role; every permission when none are given.
     *
     * @param  iterable<mixed>|null  $permissions
     */
    public function detachPermissions(?iterable $permissions = null): static;
}
