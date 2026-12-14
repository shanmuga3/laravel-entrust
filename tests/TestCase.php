<?php

namespace Shanmuga\LaravelEntrust\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Shanmuga\LaravelEntrust\Facades\LaravelEntrustFacade;
use Shanmuga\LaravelEntrust\LaravelEntrustServiceProvider;
use Shanmuga\LaravelEntrust\Tests\Models\Permission;
use Shanmuga\LaravelEntrust\Tests\Models\Role;
use Shanmuga\LaravelEntrust\Tests\Models\User;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [LaravelEntrustServiceProvider::class];
    }

    protected function getPackageAliases($app)
    {
        return ['LaravelEntrust' => LaravelEntrustFacade::class];
    }

    protected function defineEnvironment($app)
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        $app['config']->set('cache.default', 'array');

        $app['config']->set('entrust.user_model', User::class);
        $app['config']->set('entrust.models.role', Role::class);
        $app['config']->set('entrust.models.permission', Permission::class);
    }
}
