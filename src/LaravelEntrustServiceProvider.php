<?php

/**
 * This file is part of Laravel Entrust,
 * Handle Role-based Permissions for Laravel.
 *
 * @license     MIT
 * @package     Shanmuga\LaravelEntrust
 * @category    Provider
 * @author      Shanmugarajan
 */

namespace Shanmuga\LaravelEntrust;

use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;
use Shanmuga\LaravelEntrust\Middleware\LaravelEntrustAbility;
use Shanmuga\LaravelEntrust\Middleware\LaravelEntrustPermission;
use Shanmuga\LaravelEntrust\Middleware\LaravelEntrustRole;

class LaravelEntrustServiceProvider extends ServiceProvider
{
    /**
     * Indicates if loading of the provider is deferred.
     *
     * @var bool
     */
    protected $defer = false;

    /**
     * The middlewares to be registered.
     *
     * @var array
     */
    protected $middlewares = [
        'role' => LaravelEntrustRole::class,
        'permission' => LaravelEntrustPermission::class,
        'ability' => LaravelEntrustAbility::class,
    ];

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        $this->publishes([
            __DIR__.'/config/entrust.php' => config_path('entrust.php'),
            __DIR__.'/config/entrust_seeder.php' => config_path('entrust_seeder.php'),
        ], 'LaravelEntrust');

        $this->loadViewsFrom(__DIR__.'/resources/views', 'laravel-entrust');

        $this->loadRoutesFrom(__DIR__.'/Routes/web.php');

        $this->callAfterResolving('blade.compiler', function ($blade) {
            $this->registerBladeDirectives($blade);
        });

        $this->registerMiddlewares();

        if ($this->app->runningInConsole()) {
            $this->commands([
                Commands\MakeMigrationCommand::class,
                Commands\MakeSeederCommand::class,
                Commands\SetupCommand::class,
                Commands\MakePermissionCommand::class,
                Commands\MakeRoleCommand::class,
            ]);
        }
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->mergeConfigFrom(
            __DIR__.'/config/entrust.php', 'entrust'
        );
        $this->mergeConfigFrom(
            __DIR__.'/config/entrust_seeder.php', 'entrust_seeder'
        );

        $this->app->bind('laravel_entrust', function ($app) {
            return new LaravelEntrust($app);
        });

        $this->app->alias('LaravelEntrust', 'Shanmuga\LaravelEntrust\Facades\LaravelEntrustFacade');
    }

    /**
     * Register the blade directives
     *
     * @param  BladeCompiler  $blade
     * @return void
     */
    protected function registerBladeDirectives($blade)
    {
        $facade = '\\'.Facades\LaravelEntrustFacade::class;

        // Call to LaravelEntrust::hasRole
        $blade->directive('role', function ($expression) use ($facade) {
            return "<?php if ({$facade}::hasRole({$expression})) : ?>";
        });

        $blade->directive('elseifrole', function ($expression) use ($facade) {
            return "<?php elseif ({$facade}::hasRole({$expression})) : ?>";
        });

        $blade->directive('elserole', function () {
            return '<?php else: ?>';
        });

        $blade->directive('endrole', function ($expression) {
            return '<?php endif; // LaravelEntrust::hasRole ?>';
        });

        // Call to LaravelEntrust::can
        $blade->directive('permission', function ($expression) use ($facade) {
            return "<?php if ({$facade}::can({$expression})) : ?>";
        });

        $blade->directive('elseifpermission', function ($expression) use ($facade) {
            return "<?php elseif ({$facade}::can({$expression})) : ?>";
        });

        $blade->directive('elsepermission', function () {
            return '<?php else: ?>';
        });

        $blade->directive('endpermission', function ($expression) {
            return '<?php endif; // LaravelEntrust::can ?>';
        });

        // Call to LaravelEntrust::ability
        $blade->directive('ability', function ($expression) use ($facade) {
            return "<?php if ({$facade}::ability({$expression})) : ?>";
        });

        $blade->directive('endability', function ($expression) {
            return '<?php endif; // LaravelEntrust::ability ?>';
        });
    }

    /**
     * Register the middlewares automatically.
     *
     * @return void
     */
    protected function registerMiddlewares()
    {
        if (! $this->app['config']->get('entrust.middleware.register')) {
            return;
        }

        $router = $this->app['router'];

        if (method_exists($router, 'middleware')) {
            $registerMethod = 'middleware';
        } elseif (method_exists($router, 'aliasMiddleware')) {
            $registerMethod = 'aliasMiddleware';
        } else {
            return;
        }

        foreach ($this->middlewares as $key => $class) {
            $router->$registerMethod($key, $class);
        }
    }
}
