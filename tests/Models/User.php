<?php

namespace Shanmuga\LaravelEntrust\Tests\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Shanmuga\LaravelEntrust\Traits\LaravelEntrustUserTrait;

class User extends Authenticatable
{
    use LaravelEntrustUserTrait;

    protected $table = 'users';

    protected $guarded = [];
}
