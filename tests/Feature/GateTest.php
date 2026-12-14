<?php

namespace Shanmuga\LaravelEntrust\Tests\Feature;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use Shanmuga\LaravelEntrust\Tests\Fakes\FakeUser;
use Shanmuga\LaravelEntrust\Tests\TestCase;

class GateTest extends TestCase
{
    public function test_the_gate_grants_entrust_permissions(): void
    {
        $user = new FakeUser([], ['edit-post']);

        $this->assertTrue(Gate::forUser($user)->allows('edit-post'));
        $this->assertFalse(Gate::forUser($user)->allows('delete-post'));
    }

    public function test_gate_definitions_still_decide_for_users_without_the_permission(): void
    {
        Gate::define('update-post', fn (FakeUser $user, object $post) => $post->user_id === $user->id);

        $user = new FakeUser;

        $this->assertTrue(Gate::forUser($user)->allows('update-post', (object) ['user_id' => 1]));
        $this->assertFalse(Gate::forUser($user)->allows('update-post', (object) ['user_id' => 2]));
    }

    public function test_the_can_middleware_and_blade_can_use_entrust_permissions(): void
    {
        $this->actingAs(new FakeUser([], ['edit-post']));

        Route::get('/edit', fn () => 'ok')->middleware('can:edit-post');
        Route::get('/delete', fn () => 'ok')->middleware('can:delete-post');

        $this->get('/edit')->assertOk();
        $this->get('/delete')->assertForbidden();

        $this->assertSame('yes', trim($this->blade("@can('edit-post') yes @else no @endcan")->__toString()));
    }

    #[DefineEnvironment('disableGate')]
    public function test_the_gate_hook_can_be_turned_off(): void
    {
        $this->assertFalse(Gate::forUser(new FakeUser([], ['edit-post']))->allows('edit-post'));
    }

    public function test_enum_abilities_are_matched_by_value(): void
    {
        $user = new FakeUser([], ['edit-post']);

        $this->assertTrue(Gate::forUser($user)->allows(GateTestAbility::EditPost));
        $this->assertFalse(Gate::forUser($user)->allows(GateTestAbility::DeletePost));
    }

    public function test_guests_are_not_granted_anything(): void
    {
        $this->assertFalse(Gate::allows('edit-post'));
    }

    protected function disableGate($app): void
    {
        $app['config']->set('entrust.gate.register', false);
    }
}

enum GateTestAbility: string
{
    case EditPost = 'edit-post';
    case DeletePost = 'delete-post';
}
