<?php

namespace Shanmuga\LaravelEntrust\Tests\Database;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Shanmuga\LaravelEntrust\Tests\DatabaseTestCase;
use Shanmuga\LaravelEntrust\Tests\Models\Permission;
use Shanmuga\LaravelEntrust\Tests\Models\Post;
use Shanmuga\LaravelEntrust\Tests\Models\Role;
use Shanmuga\LaravelEntrust\Tests\Models\SoftDeletingUser;
use Shanmuga\LaravelEntrust\Tests\Models\User;

class UserTraitTest extends DatabaseTestCase
{
    private User $user;

    private Role $admin;

    private Role $editor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Role::create(['name' => 'admin']);
        $this->editor = Role::create(['name' => 'editor']);

        $this->admin->attachPermissions([
            Permission::create(['name' => 'create-users']),
            Permission::create(['name' => 'read-users']),
            Permission::create(['name' => 'create-post']),
        ]);
        $this->editor->attachPermission(Permission::create(['name' => 'edit-post']));

        $this->user = $this->makeUser();
        $this->user->attachRole($this->admin);
    }

    public function test_has_role(): void
    {
        $this->assertTrue($this->user->hasRole('admin'));
        $this->assertFalse($this->user->hasRole('editor'));
        $this->assertTrue($this->user->hasRole(['editor', 'admin']));
        $this->assertFalse($this->user->hasRole(['editor', 'admin'], true));
    }

    public function test_has_role_accepts_a_pipe_separated_string(): void
    {
        $this->assertTrue($this->user->hasRole('editor|admin'));
        $this->assertFalse($this->user->hasRole('editor|admin', true));
    }

    public function test_has_role_and_has_permission_return_false_for_null_or_empty(): void
    {
        $this->assertFalse($this->user->hasRole(null));
        $this->assertFalse($this->user->hasRole(''));
        $this->assertFalse($this->user->hasPermission(null));
        $this->assertFalse($this->user->hasPermission(''));
    }

    public function test_has_permission(): void
    {
        $this->assertTrue($this->user->hasPermission('create-post'));
        $this->assertFalse($this->user->hasPermission('edit-post'));
        $this->assertTrue($this->user->hasPermission(['edit-post', 'create-post']));
        $this->assertFalse($this->user->hasPermission(['edit-post', 'create-post'], true));
        $this->assertTrue($this->user->hasPermission('edit-post|create-post'));
        $this->assertTrue($this->user->hasPermission('*-users'));
        $this->assertFalse($this->user->hasPermission('delete-*'));
    }

    public function test_is_able_to_is_an_alias(): void
    {
        $this->assertTrue($this->user->isAbleTo('create-post'));
        $this->assertFalse($this->user->isAbleTo('edit-post'));
    }

    public function test_laravels_can_answers_entrust_permissions_through_the_gate(): void
    {
        $this->assertTrue($this->user->can('create-post'));
        $this->assertFalse($this->user->can('edit-post'));
        $this->assertTrue($this->user->can('*-users'));
        $this->assertTrue($this->user->canAny(['edit-post', 'create-post']));
        $this->assertFalse($this->user->can(['edit-post', 'create-post']));
    }

    public function test_laravels_can_still_uses_gate_definitions_and_arguments(): void
    {
        Gate::define('update-post', fn (User $user, Post $post) => $user->owns($post));

        $this->assertTrue($this->user->can('update-post', new Post(['user_id' => $this->user->id])));
        $this->assertFalse($this->user->can('update-post', new Post(['user_id' => $this->user->id + 1])));
    }

    public function test_ability(): void
    {
        $this->assertTrue($this->user->ability('admin,owner', 'edit-post'));
        $this->assertTrue($this->user->ability(['owner'], ['create-post']));
        $this->assertFalse($this->user->ability('owner', 'edit-post'));
        $this->assertFalse($this->user->ability('admin,owner', 'create-post', ['validate_all' => true]));
        $this->assertTrue($this->user->ability('admin', 'create-post,read-users', ['validate_all' => true]));

        $this->assertSame(
            ['roles' => ['admin' => true, 'owner' => false], 'permissions' => ['create-post' => true]],
            $this->user->ability('admin,owner', 'create-post', ['return_type' => 'array'])
        );

        [$passed, $details] = $this->user->ability('admin', 'edit-post', ['return_type' => 'both', 'validate_all' => true]);
        $this->assertFalse($passed);
        $this->assertSame(['edit-post' => false], $details['permissions']);
    }

    public function test_ability_rejects_invalid_options(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->user->ability('admin', 'create-post', ['return_type' => 'json']);
    }

    public function test_attach_role_accepts_a_model_an_array_or_an_id(): void
    {
        $owner = Role::create(['name' => 'owner']);

        $this->user->attachRole($this->editor);
        $this->user->attachRole(['id' => $owner->id]);
        $this->user->detachRole($this->admin->id);

        $this->assertEqualsCanonicalizing(
            ['editor', 'owner'],
            $this->user->roles()->pluck('name')->all()
        );
    }

    public function test_get_roles_returns_the_role_names(): void
    {
        $this->user->attachRole($this->editor);

        $this->assertEqualsCanonicalizing(['admin', 'editor'], $this->user->getRoles());
    }

    public function test_sync_roles_replaces_the_roles(): void
    {
        $owner = Role::create(['name' => 'owner']);
        $this->assertTrue($this->user->hasRole('admin'));

        $this->user->syncRoles([$this->editor, $owner->id, ['id' => $owner->id]]);

        $this->assertEqualsCanonicalizing(['editor', 'owner'], $this->user->getRoles());
        $this->assertFalse($this->user->hasRole('admin'));

        $this->user->syncRoles([]);
        $this->assertSame([], $this->user->getRoles());
    }

    public function test_attach_and_detach_roles(): void
    {
        $this->user->attachRoles([$this->editor]);
        $this->assertCount(2, $this->user->roles()->get());

        $this->user->detachRoles();
        $this->assertCount(0, $this->user->roles()->get());
    }

    public function test_attach_role_flushes_the_cached_roles(): void
    {
        $this->assertFalse($this->user->hasRole('editor'));

        $this->user->attachRole($this->editor);
        $this->assertTrue($this->user->hasRole('editor'));

        $this->user->detachRole($this->editor);
        $this->assertFalse($this->user->hasRole('editor'));
    }

    public function test_roles_are_cached_per_user(): void
    {
        $other = $this->makeUser('John');
        $other->attachRole($this->editor);

        $this->user->hasRole('admin');
        $other->hasRole('editor');

        $this->assertSame('entrust:users:'.$this->user->id.':roles', $this->user->rolesCacheKey());
        $this->assertTrue(Cache::has($this->user->rolesCacheKey()));
        $this->assertTrue(Cache::has($other->rolesCacheKey()));

        // Changing one user's roles leaves the other user's cache alone.
        $this->user->attachRole($this->editor);
        $this->assertFalse(Cache::has($this->user->rolesCacheKey()));
        $this->assertTrue(Cache::has($other->rolesCacheKey()));
    }

    public function test_roles_are_cached_until_flushed(): void
    {
        $this->user->hasRole('admin');

        // A change that bypasses the package is not seen until the cache is flushed.
        DB::table('role_user')->delete();
        $this->assertTrue($this->user->hasRole('admin'));

        $this->user->syncRoles();
        $this->assertFalse($this->user->hasRole('admin'));
    }

    public function test_cache_can_be_disabled(): void
    {
        config(['entrust.cache.enabled' => false]);

        $this->user->hasRole('admin');

        $this->assertFalse(Cache::has($this->user->rolesCacheKey()));
    }

    public function test_all_permissions(): void
    {
        $this->user->attachRole($this->editor);
        $this->editor->attachPermission(Permission::where('name', 'create-post')->first());

        $this->assertEqualsCanonicalizing(
            ['create-users', 'read-users', 'create-post', 'edit-post'],
            $this->user->allPermissions()->pluck('name')->all()
        );
    }

    public function test_with_role_scope(): void
    {
        $this->makeUser('Bob')->attachRole($this->editor);

        $this->assertSame(['Jane'], User::withRole('admin')->pluck('name')->all());
        $this->assertSame(['Bob'], User::withRole('editor')->pluck('name')->all());
    }

    public function test_owns(): void
    {
        $mine = Post::create(['user_id' => $this->user->id]);
        $theirs = Post::create(['user_id' => $this->user->id + 100]);
        $authored = Post::create(['author_id' => $this->user->id]);

        $this->assertTrue($this->user->owns($mine));
        $this->assertFalse($this->user->owns($theirs));
        $this->assertTrue($this->user->owns($authored, 'author_id'));
    }

    public function test_has_role_and_owns(): void
    {
        $post = Post::create(['user_id' => $this->user->id]);

        $this->assertTrue($this->user->hasRoleAndOwns('admin', $post));
        $this->assertFalse($this->user->hasRoleAndOwns('editor', $post));
        $this->assertFalse($this->user->hasRoleAndOwns(['admin', 'editor'], $post, ['requireAll' => true]));
        $this->assertFalse($this->user->hasRoleAndOwns('admin', $post, ['foreignKeyName' => 'author_id']));
    }

    public function test_can_and_owns(): void
    {
        $post = Post::create(['user_id' => $this->user->id]);

        $this->assertTrue($this->user->canAndOwns('create-post', $post));
        $this->assertFalse($this->user->canAndOwns('edit-post', $post));
        $this->assertFalse($this->user->canAndOwns('create-post', Post::create(['user_id' => 999])));
    }

    public function test_owns_options_are_validated(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->user->hasRoleAndOwns('admin', new Post, ['requireAll' => 'yes']);
    }

    public function test_deleting_a_user_detaches_its_roles(): void
    {
        $this->user->delete();

        $this->assertSame(0, DB::table('role_user')->count());
    }

    public function test_soft_deleting_a_user_keeps_its_roles_until_force_deleted(): void
    {
        $user = SoftDeletingUser::find($this->user->id);

        $user->delete();
        $this->assertSame(1, DB::table('role_user')->count());

        $user->forceDelete();
        $this->assertSame(0, DB::table('role_user')->count());
    }
}
