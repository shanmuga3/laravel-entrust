<?php

namespace Shanmuga\LaravelEntrust\Tests\Database;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Shanmuga\LaravelEntrust\Tests\DatabaseTestCase;
use Shanmuga\LaravelEntrust\Tests\Models\Permission;
use Shanmuga\LaravelEntrust\Tests\Models\Role;

class RoleTraitTest extends DatabaseTestCase
{
    private Role $role;

    protected function setUp(): void
    {
        parent::setUp();

        $this->role = Role::create(['name' => 'admin', 'display_name' => 'Admin', 'description' => 'Everything']);
    }

    private function permissionNames(): array
    {
        return $this->role->permissions()->pluck('name')->sort()->values()->all();
    }

    public function test_roles_and_permissions_are_mass_assignable(): void
    {
        $this->assertSame('Admin', $this->role->fresh()->display_name);
        $this->assertSame('Read', Permission::create(['name' => 'read', 'display_name' => 'Read'])->display_name);
    }

    public function test_attach_permission_accepts_a_model_an_id_a_numeric_string_or_an_array(): void
    {
        $a = Permission::create(['name' => 'a']);
        $b = Permission::create(['name' => 'b']);
        $c = Permission::create(['name' => 'c']);
        $d = Permission::create(['name' => 'd']);

        $this->role->attachPermission($a);
        $this->role->attachPermission($b->id);
        $this->role->attachPermission((string) $c->id);
        $this->role->attachPermission(['id' => $d->id]);

        $this->assertSame(['a', 'b', 'c', 'd'], $this->permissionNames());
    }

    public function test_detach_permission_accepts_a_model_or_an_id(): void
    {
        $a = Permission::create(['name' => 'a']);
        $b = Permission::create(['name' => 'b']);
        $this->role->attachPermissions([$a, $b]);

        $this->role->detachPermission($a->id);
        $this->assertSame(['b'], $this->permissionNames());

        $this->role->detachPermission($b);
        $this->assertSame([], $this->permissionNames());
    }

    public function test_attach_permission_rejects_a_name(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->role->attachPermission('edit-user');
    }

    public function test_detach_permissions_without_arguments_detaches_all(): void
    {
        $this->role->attachPermissions([Permission::create(['name' => 'a']), Permission::create(['name' => 'b'])]);

        $this->role->detachPermissions();

        $this->assertSame([], $this->permissionNames());
    }

    public function test_sync_permissions(): void
    {
        $a = Permission::create(['name' => 'a']);
        $b = Permission::create(['name' => 'b']);
        $this->role->attachPermission($a);

        $this->role->syncPermissions([$b->id]);
        $this->assertSame(['b'], $this->permissionNames());

        $this->role->syncPermissions([]);
        $this->assertSame([], $this->permissionNames());
    }

    public function test_has_permission_supports_arrays_pipes_and_wildcards(): void
    {
        $this->role->attachPermissions([
            Permission::create(['name' => 'create-users']),
            Permission::create(['name' => 'read-users']),
        ]);

        $this->assertTrue($this->role->hasPermission('read-users'));
        $this->assertFalse($this->role->hasPermission('delete-users'));
        $this->assertTrue($this->role->hasPermission(['delete-users', 'read-users']));
        $this->assertFalse($this->role->hasPermission(['delete-users', 'read-users'], true));
        $this->assertTrue($this->role->hasPermission('delete-users|read-users'));
        $this->assertTrue($this->role->hasPermission('*-users'));
        $this->assertFalse($this->role->hasPermission('*-posts'));
    }

    public function test_changing_permissions_is_seen_by_users_with_the_role(): void
    {
        $user = $this->makeUser();
        $user->attachRole($this->role);
        $permission = Permission::create(['name' => 'edit-post']);

        $this->assertFalse($user->hasPermission('edit-post'));

        $this->role->attachPermission($permission);
        $this->assertTrue($user->hasPermission('edit-post'));

        $this->role->detachPermission($permission);
        $this->assertFalse($user->hasPermission('edit-post'));
    }

    public function test_deleting_a_role_detaches_users_and_permissions(): void
    {
        $user = $this->makeUser();
        $user->attachRole($this->role);
        $this->role->attachPermission(Permission::create(['name' => 'a']));
        $this->assertTrue($user->hasRole('admin'));

        $this->role->delete();

        $this->assertSame(0, DB::table('role_user')->count());
        $this->assertSame(0, DB::table('permission_role')->count());
        $this->assertFalse($user->hasRole('admin'));
    }

    public function test_renaming_a_role_is_seen_by_its_users(): void
    {
        $user = $this->makeUser();
        $user->attachRole($this->role);
        $this->assertTrue($user->hasRole('admin'));

        $this->role->update(['name' => 'administrator']);

        $this->assertFalse($user->hasRole('admin'));
        $this->assertTrue($user->hasRole('administrator'));
    }

    public function test_renaming_a_permission_is_seen_by_its_roles(): void
    {
        $permission = Permission::create(['name' => 'edit-post']);
        $this->role->attachPermission($permission);
        $this->assertTrue($this->role->hasPermission('edit-post'));

        $permission->update(['name' => 'update-post']);

        $this->assertFalse($this->role->hasPermission('edit-post'));
        $this->assertTrue($this->role->hasPermission('update-post'));
    }
}
