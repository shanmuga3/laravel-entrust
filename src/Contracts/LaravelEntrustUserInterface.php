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
use Illuminate\Support\Collection;

interface LaravelEntrustUserInterface
{
    /**
     * Many-to-Many relations with Role.
     */
    public function roles(): BelongsToMany;

    /**
     * Checks if the user has a role by its name.
     *
     * @param  string|array<int, string>|null  $name  A role name, a pipe separated string or an array of names.
     * @param  bool  $requireAll  All roles in the array are required.
     */
    public function hasRole(string|array|null $name, bool $requireAll = false): bool;

    /**
     * Check if the user has a permission by its name.
     *
     * @param  string|array<int, string>|null  $permission  A permission name, a pipe separated string or an array of names.
     * @param  bool  $requireAll  All permissions in the array are required.
     */
    public function hasPermission(string|array|null $permission, bool $requireAll = false): bool;

    /**
     * Checks role(s) and permission(s).
     *
     * @param  string|array<int, string>  $roles  An array of roles or a comma separated string.
     * @param  string|array<int, string>  $permissions  An array of permissions or a comma separated string.
     * @param  array{validate_all?: bool, return_type?: string}  $options
     * @return bool|array<mixed>
     *
     * @throws \InvalidArgumentException
     */
    public function ability(string|array $roles, string|array $permissions, array $options = []): bool|array;

    /**
     * Attach a role to the user.
     */
    public function attachRole(mixed $role): static;

    /**
     * Detach a role from the user.
     */
    public function detachRole(mixed $role): static;

    /**
     * Attach multiple roles to the user.
     *
     * @param  iterable<mixed>  $roles
     */
    public function attachRoles(iterable $roles = []): static;

    /**
     * Detach multiple roles from the user; every role when none are given.
     *
     * @param  iterable<mixed>|null  $roles
     */
    public function detachRoles(?iterable $roles = null): static;

    /**
     * Return all the user's permissions, without duplicates.
     */
    public function allPermissions(): Collection;
}
