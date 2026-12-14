<?php

namespace Shanmuga\LaravelEntrust\Tests\Database;

use Database\Seeders\LaravelEntrustSeeder;
use Illuminate\Console\Command;
use Illuminate\Console\OutputStyle;
use Shanmuga\LaravelEntrust\Tests\DatabaseTestCase;
use Shanmuga\LaravelEntrust\Tests\Models\Permission;
use Shanmuga\LaravelEntrust\Tests\Models\Role;
use Shanmuga\LaravelEntrust\Tests\Models\User;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

class SeederTest extends DatabaseTestCase
{
    public function test_the_generated_seeder_creates_roles_permissions_and_users(): void
    {
        config([
            'entrust_seeder.role_structure' => [
                'admin' => ['users' => 'c,r', 'profile' => 'r'],
                'editor' => ['profile' => 'r,u'],
            ],
            'entrust_seeder.user_roles' => [
                'admin' => [['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret']],
            ],
        ]);

        $this->runSeeder();

        $this->assertEqualsCanonicalizing(['admin', 'editor'], Role::pluck('name')->all());
        $this->assertEqualsCanonicalizing(
            ['create-users', 'read-users', 'read-profile', 'update-profile'],
            Permission::pluck('name')->all()
        );

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertTrue($admin->hasPermission('create-users'));
        $this->assertFalse($admin->hasPermission('update-profile'));
        $this->assertNotSame('secret', $admin->password);
    }

    public function test_the_seeder_can_run_twice_and_keeps_existing_users(): void
    {
        $existing = $this->makeUser('Existing');
        config([
            'entrust_seeder.role_structure' => ['admin' => ['users' => 'c,r']],
            'entrust_seeder.user_roles' => [
                'admin' => [['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret']],
            ],
        ]);

        $this->runSeeder();
        $this->runSeeder();

        $this->assertSame(1, Role::count());
        $this->assertSame(2, Permission::count());
        $this->assertSame(2, User::count());
        $this->assertTrue(User::whereKey($existing->id)->exists());
        $this->assertSame(1, User::where('email', 'admin@example.com')->firstOrFail()->roles()->count());
    }

    public function test_the_seeder_creates_no_users_by_default(): void
    {
        $this->runSeeder();

        $this->assertSame(0, User::count());
        $this->assertGreaterThan(0, Role::count());
    }

    public function test_truncating_keeps_the_users_table(): void
    {
        $user = $this->makeUser();
        $old = Role::create(['name' => 'old']);
        $user->attachRole($old);
        config([
            'entrust_seeder.truncate_tables' => true,
            'entrust_seeder.role_structure' => ['admin' => ['users' => 'r']],
        ]);

        $this->runSeeder();

        $this->assertSame(['admin'], Role::pluck('name')->all());
        $this->assertTrue(User::whereKey($user->id)->exists());
        $this->assertSame(0, $user->roles()->count());
    }

    private function runSeeder(): void
    {
        $code = view('laravel-entrust::seeder')->with([
            'role' => config('entrust.models.role'),
            'permission' => config('entrust.models.permission'),
            'user' => config('entrust.user_model'),
        ])->render();

        if (! class_exists('Database\\Seeders\\LaravelEntrustSeeder', false)) {
            $path = tempnam(sys_get_temp_dir(), 'entrust').'.php';
            file_put_contents($path, $code);
            require $path;
            unlink($path);
        }

        $command = new class extends Command
        {
            protected $name = 'entrust:test-seed';
        };
        $command->setLaravel($this->app);
        $command->setOutput(new OutputStyle(new ArrayInput([]), new BufferedOutput));

        $seeder = new LaravelEntrustSeeder;
        $seeder->setContainer($this->app)->setCommand($command);
        $seeder->__invoke();
    }
}
