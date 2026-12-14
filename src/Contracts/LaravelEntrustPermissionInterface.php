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

interface LaravelEntrustPermissionInterface
{
    /**
     * Many-to-Many relations with role model.
     */
    public function roles(): BelongsToMany;
}
