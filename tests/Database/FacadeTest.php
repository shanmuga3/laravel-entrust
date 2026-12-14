<?php

namespace Shanmuga\LaravelEntrust\Tests\Database;

use Shanmuga\LaravelEntrust\Facades\LaravelEntrustFacade as LaravelEntrust;
use Shanmuga\LaravelEntrust\Tests\DatabaseTestCase;
use Shanmuga\LaravelEntrust\Tests\Models\Permission;
use Shanmuga\LaravelEntrust\Tests\Models\Post;
use Shanmuga\LaravelEntrust\Tests\Models\Role;

class FacadeTest extends DatabaseTestCase
{
    public function test_facade_checks_the_authenticated_user(): void
    {
        $role = Role::create(['name' => 'admin']);
        $role->attachPermission(Permission::create(['name' => 'create-post']));
        $user = $this->makeUser();
        $user->attachRole($role);
        $post = Post::create(['user_id' => $user->id]);

        $this->actingAs($user);

        $this->assertTrue(LaravelEntrust::hasRole('admin'));
        $this->assertFalse(LaravelEntrust::hasRole('editor'));
        $this->assertTrue(LaravelEntrust::can('create-post'));
        $this->assertTrue(LaravelEntrust::ability('editor', 'create-post'));
        $this->assertTrue(LaravelEntrust::owns($post));
        $this->assertTrue(LaravelEntrust::hasRoleAndOwns('admin', $post));
        $this->assertTrue(LaravelEntrust::canAndOwns('create-post', $post));
        $this->assertFalse(LaravelEntrust::canAndOwns('create-post', $post, ['foreignKeyName' => 'author_id']));
        $this->assertTrue($user->is(LaravelEntrust::user()));
    }
}
