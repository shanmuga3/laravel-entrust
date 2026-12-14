<?php

namespace Shanmuga\LaravelEntrust\Tests\Feature;

use Illuminate\Support\Facades\Route;
use Shanmuga\LaravelEntrust\Tests\Fakes\FakeUser;
use Shanmuga\LaravelEntrust\Tests\TestCase;

class MiddlewareTest extends TestCase
{
    protected function defineEnvironment($app)
    {
        parent::defineEnvironment($app);

        $app['config']->set('auth.guards.api', ['driver' => 'session', 'provider' => 'users']);
    }

    private function route(string $middleware): string
    {
        Route::get('/protected', fn () => 'ok')->middleware($middleware);

        return '/protected';
    }

    public function test_guests_are_rejected(): void
    {
        $this->get($this->route('role:admin'))->assertForbidden();
    }

    public function test_role_middleware(): void
    {
        $this->actingAs(new FakeUser(['editor']));

        $this->get($this->route('role:admin|editor'))->assertOk();
    }

    public function test_role_middleware_rejects_missing_role(): void
    {
        $this->actingAs(new FakeUser(['editor']));

        $this->get($this->route('role:admin'))
            ->assertForbidden()
            ->assertSee(config('entrust.middleware.handlers.abort.message'));
    }

    public function test_permission_middleware(): void
    {
        $this->actingAs(new FakeUser([], ['read-users']));

        $this->get($this->route('permission:create-users|read-users'))->assertOk();
    }

    public function test_permission_middleware_rejects_missing_permission(): void
    {
        $this->actingAs(new FakeUser([], ['read-users']));

        $this->get($this->route('permission:create-users'))->assertForbidden();
    }

    public function test_middleware_uses_the_guard_parameter(): void
    {
        $this->actingAs(new FakeUser(['admin']), 'api');

        $this->get($this->route('role:admin,api'))->assertOk();
    }

    public function test_middleware_ignores_other_guards(): void
    {
        $this->actingAs(new FakeUser(['admin']), 'api');

        $this->get($this->route('role:admin'))->assertForbidden();
    }

    public function test_middleware_checks_every_default_guard(): void
    {
        config(['entrust.defaults.guard' => ['web', 'api']]);
        $this->actingAs(new FakeUser(['admin']), 'api');

        $this->get($this->route('role:admin'))->assertOk();
        $this->get('/protected')->assertOk();
    }

    public function test_ability_middleware_passes_on_any_match(): void
    {
        $this->actingAs(new FakeUser(['admin'], []));

        $this->get($this->route('ability:admin|owner,edit-user'))->assertOk();
    }

    public function test_ability_middleware_rejects_no_match(): void
    {
        $this->actingAs(new FakeUser(['editor'], ['read-users']));

        $this->get($this->route('ability:admin|owner,edit-user'))->assertForbidden();
    }

    public function test_ability_middleware_guard_and_validate_all(): void
    {
        $user = new FakeUser(['admin'], ['create-post']);
        $this->actingAs($user, 'api');

        $this->get($this->route('ability:admin|owner,create-post,api,true'))->assertForbidden();
        $this->assertSame(['validate_all' => true], $user->lastAbilityOptions);

        Route::get('/all', fn () => 'ok')->middleware('ability:admin,create-post,api,true');
        $this->get('/all')->assertOk();
    }

    public function test_ability_middleware_checks_every_default_guard(): void
    {
        config(['entrust.defaults.guard' => ['web', 'api']]);
        $this->actingAs(new FakeUser(['admin']), 'api');

        $this->get($this->route('ability:admin,edit-user'))->assertOk();
    }

    public function test_redirect_handler(): void
    {
        config([
            'entrust.middleware.handling' => 'redirect',
            'entrust.middleware.handlers.redirect' => [
                'url' => '/home',
                'message' => ['key' => 'error', 'content' => 'Denied'],
            ],
        ]);
        $this->actingAs(new FakeUser(['editor']));

        $this->get($this->route('role:admin'))
            ->assertRedirect('/home')
            ->assertSessionHas('error', 'Denied');
    }

    public function test_json_requests_get_a_403_instead_of_a_redirect(): void
    {
        config(['entrust.middleware.handling' => 'redirect']);
        $this->actingAs(new FakeUser(['editor']));

        $this->getJson($this->route('role:admin'))
            ->assertForbidden()
            ->assertJson(['message' => config('entrust.middleware.handlers.abort.message')]);
    }
}
