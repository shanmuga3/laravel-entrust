<?php

namespace Shanmuga\LaravelEntrust\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Shanmuga\LaravelEntrust\Tests\Models\User;

/**
 * Tests that need a database. They run against in-memory SQLite, using the
 * migration the package generates.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected function defineDatabaseMigrations()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('author_id')->nullable();
        });

        $this->runPackageMigration();
    }

    /**
     * Render the package's migration template and run it.
     */
    protected function runPackageMigration(): void
    {
        $code = view('laravel-entrust::migration')
            ->with(['entrust' => Config::get('entrust'), 'class' => 'LaravelEntrustTestSetupTables'])
            ->render();

        if (! class_exists('LaravelEntrustTestSetupTables', false)) {
            $path = tempnam(sys_get_temp_dir(), 'entrust').'.php';
            file_put_contents($path, $code);
            require $path;
            unlink($path);
        }

        (new \LaravelEntrustTestSetupTables)->up();
    }

    protected function makeUser(string $name = 'Jane', array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => $name,
            'email' => strtolower($name).'@example.com',
        ], $attributes));
    }
}
