<?php

namespace Shanmuga\LaravelEntrust\Tests\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class SoftDeletingPermission extends Permission
{
    use SoftDeletes;
}
