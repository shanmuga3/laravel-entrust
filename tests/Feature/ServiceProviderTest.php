<?php

namespace Shanmuga\LaravelEntrust\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Shanmuga\LaravelEntrust\Contracts\LaravelEntrustPermissionInterface;
use Shanmuga\LaravelEntrust\Contracts\LaravelEntrustRoleInterface;
use Shanmuga\LaravelEntrust\Facades\LaravelEntrustFacade;
use Shanmuga\LaravelEntrust\LaravelEntrust;
use Shanmuga\LaravelEntrust\Middleware\LaravelEntrustAbility;
use Shanmuga\LaravelEntrust\Middleware\LaravelEntrustPermission;
use Shanmuga\LaravelEntrust\Middleware\LaravelEntrustRole;
use Shanmuga\LaravelEntrust\Tests\Fakes\FakeUser;
use Shanmuga\LaravelEntrust\Tests\Models\Permission;
use Shanmuga\LaravelEntrust\Tests\Models\Role;
use Shanmuga\LaravelEntrust\Tests\TestCase;

class ServiceProviderTest extends TestCase
{
    public function test_it_registers_the_middleware_aliases(): void
    {
        $aliases = $this->app['router']->getMiddleware();

        $this->assertSame(LaravelEntrustRole::class, $aliases['role']);
        $this->assertSame(LaravelEntrustPermission::class, $aliases['permission']);
        $this->assertSame(LaravelEntrustAbility::class, $aliases['ability']);
    }

    public function test_it_merges_the_package_config(): void
    {
        $this->assertSame('roles', config('entrust.tables.roles'));
        $this->assertTrue(config('entrust.cache.enabled'));
        $this->assertSame(60, config('entrust.cache.expiration_time'));
        $this->assertIsArray(config('entrust_seeder.role_structure'));
    }

    public function test_it_registers_the_artisan_commands(): void
    {
        $commands = Artisan::all();

        foreach (['setup', 'migration', 'seeder', 'role', 'permission'] as $name) {
            $this->assertArrayHasKey("laravel-entrust:{$name}", $commands);
        }
    }

    public function test_the_facade_resolves_the_laravel_entrust_service(): void
    {
        $this->assertInstanceOf(LaravelEntrust::class, LaravelEntrustFacade::getFacadeRoot());
    }

    public function test_the_service_can_be_resolved_by_class_name(): void
    {
        $this->assertInstanceOf(LaravelEntrust::class, $this->app->make(LaravelEntrust::class));
    }

    public function test_the_role_model_implements_the_role_contract(): void
    {
        $this->assertInstanceOf(LaravelEntrustRoleInterface::class, new Role);
        $this->assertInstanceOf(LaravelEntrustPermissionInterface::class, new Permission);
    }

    public function test_the_facade_returns_the_user_of_a_given_guard(): void
    {
        config(['auth.guards.api' => ['driver' => 'session', 'provider' => 'users']]);
        $user = new FakeUser(['admin']);
        $this->actingAs($user, 'api');

        $this->assertSame($user, LaravelEntrustFacade::user('api'));
        $this->assertNull(LaravelEntrustFacade::user('web'));
    }

    public function test_the_facade_returns_false_for_guests(): void
    {
        $this->assertFalse(LaravelEntrustFacade::hasRole('admin'));
        $this->assertFalse(LaravelEntrustFacade::can('edit-user'));
        $this->assertFalse(LaravelEntrustFacade::ability('admin', 'edit-user'));
        $this->assertFalse(LaravelEntrustFacade::owns(new \stdClass));
        $this->assertFalse(LaravelEntrustFacade::hasRoleAndOwns('admin', new \stdClass));
        $this->assertFalse(LaravelEntrustFacade::canAndOwns('edit-user', new \stdClass));
        $this->assertNull(LaravelEntrustFacade::user());
    }
}
