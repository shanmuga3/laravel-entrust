<?php

/**
 * This file is part of Laravel Entrust,
 * Handle Role-based Permissions for Laravel.
 *
 * @license     MIT
 * @package     Shanmuga\LaravelEntrust
 * @category    Models
 * @author      Shanmugarajan
 */

declare(strict_types=1);

namespace Shanmuga\LaravelEntrust\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;
use Shanmuga\LaravelEntrust\Contracts\LaravelEntrustPermissionInterface;
use Shanmuga\LaravelEntrust\Traits\LaravelEntrustPermissionTrait;

class EntrustPermission extends Model implements LaravelEntrustPermissionInterface
{
    use LaravelEntrustPermissionTrait;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = ['name', 'display_name', 'description'];

    /**
     * Creates a new instance of the model.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = Config::get('entrust.tables.permissions');
    }
}
