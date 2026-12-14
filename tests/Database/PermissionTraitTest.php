<?php

namespace Shanmuga\LaravelEntrust\Tests\Database;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Shanmuga\LaravelEntrust\Tests\DatabaseTestCase;
use Shanmuga\LaravelEntrust\Tests\Models\Permission;
use Shanmuga\LaravelEntrust\Tests\Models\Role;
use Shanmuga\LaravelEntrust\Tests\Models\SoftDeletingPermission;

class PermissionTraitTest extends DatabaseTestCase
{
    public function test_permission_belongs_to_roles(): void
    {
        $permission = Permission::create(['name' => 'edit-post']);
        Role::create(['name' => 'admin'])->attachPermission($permission);

        $this->assertSame(['admin'], $permission->roles()->pluck('name')->all());
    }

    public function test_deleting_a_permission_detaches_its_roles(): void
    {
        // Without cascading deletes, only the trait can clean up the pivot table.
        Schema::disableForeignKeyConstraints();

        $permission = Permission::create(['name' => 'edit-post']);
        Role::create(['name' => 'admin'])->attachPermission($permission);

        $permission->delete();

        $this->assertSame(0, DB::table('permission_role')->count());
    }

    public function test_soft_deleted_permission_keeps_its_roles_until_force_deleted(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->softDeletes();
        });
        Schema::disableForeignKeyConstraints();
        config(['entrust.models.permission' => SoftDeletingPermission::class]);

        $permission = SoftDeletingPermission::create(['name' => 'edit-post']);
        $role = Role::create(['name' => 'admin']);
        $role->attachPermission($permission);

        $permission->delete();
        $this->assertSame(1, DB::table('permission_role')->count());

        $permission->forceDelete();
        $this->assertSame(0, DB::table('permission_role')->count());
        $this->assertFalse($role->hasPermission('edit-post'));
    }
}
