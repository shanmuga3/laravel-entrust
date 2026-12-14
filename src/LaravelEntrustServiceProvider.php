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

declare(strict_types=1);

namespace Shanmuga\LaravelEntrust;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;
use Shanmuga\LaravelEntrust\Middleware\LaravelEntrustAbility;
use Shanmuga\LaravelEntrust\Middleware\LaravelEntrustPermission;
use Shanmuga\LaravelEntrust\Middleware\LaravelEntrustRole;

use function Illuminate\Support\enum_value;

class LaravelEntrustServiceProvider extends ServiceProvider
{
    /**
     * The middlewares to be registered.
     *
     * @var array<string, class-string>
     */
    protected array $middlewares = [
        'role' => LaravelEntrustRole::class,
        'permission' => LaravelEntrustPermission::class,
        'ability' => LaravelEntrustAbility::class,
    ];

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/config/entrust.php' => config_path('entrust.php'),
            __DIR__.'/config/entrust_seeder.php' => config_path('entrust_seeder.php'),
        ], 'LaravelEntrust');

        $this->loadViewsFrom(__DIR__.'/resources/views', 'laravel-entrust');

        $this->callAfterResolving('blade.compiler', function ($blade) {
            $this->registerBladeDirectives($blade);
        });

        $this->registerMiddlewares();

        $this->callAfterResolving(Gate::class, function (Gate $gate) {
            $this->registerGate($gate);
        });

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
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/config/entrust.php', 'entrust'
        );
        $this->mergeConfigFrom(
            __DIR__.'/config/entrust_seeder.php', 'entrust_seeder'
        );

        $this->app->bind('laravel_entrust', function ($app): LaravelEntrust {
            return new LaravelEntrust($app);
        });

        $this->app->alias('laravel_entrust', LaravelEntrust::class);
    }

    /**
     * Register the blade directives
     */
    protected function registerBladeDirectives(BladeCompiler $blade): void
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
     * Let Laravel's Gate answer Entrust permission names.
     *
     * $user->can('edit-post'), @can, $this->authorize() and the can: middleware
     * then pass for users that have the permission. When the user lacks it the
     * hook returns null, so Policies and Gate definitions still decide.
     */
    protected function registerGate(Gate $gate): void
    {
        if (! $this->app['config']->get('entrust.gate.register', true)) {
            return;
        }

        $gate->before(function ($user, mixed $ability): ?bool {
            $ability = enum_value($ability);

            if (is_string($ability) && method_exists($user, 'hasPermission') && $user->hasPermission($ability)) {
                return true;
            }

            return null;
        });
    }

    /**
     * Register the middlewares automatically.
     */
    protected function registerMiddlewares(): void
    {
        if (! $this->app['config']->get('entrust.middleware.register')) {
            return;
        }

        $router = $this->app['router'];

        foreach ($this->middlewares as $key => $class) {
            $router->aliasMiddleware($key, $class);
        }
    }
}
