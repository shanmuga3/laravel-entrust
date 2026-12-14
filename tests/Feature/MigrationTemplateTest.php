<?php

namespace Shanmuga\LaravelEntrust\Tests\Feature;

use Illuminate\Support\Facades\Config;
use Shanmuga\LaravelEntrust\Tests\TestCase;

class MigrationTemplateTest extends TestCase
{
    private function render(): string
    {
        return view('laravel-entrust::migration')
            ->with(['entrust' => Config::get('entrust')])
            ->render();
    }

    public function test_it_is_an_anonymous_migration_that_imports_the_schema_facade(): void
    {
        $code = $this->render();

        $this->assertStringContainsString('use Illuminate\\Support\\Facades\\Schema;', $code);
        $this->assertStringContainsString('return new class extends Migration', $code);
    }

    public function test_the_generated_code_is_valid_php(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'entrust').'.php';
        file_put_contents($path, $this->render());

        exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($path), $output, $status);
        unlink($path);

        $this->assertSame(0, $status, implode("\n", $output));
    }

    public function test_it_uses_the_configured_table_and_key_names(): void
    {
        Config::set('entrust.tables.role_user', 'user_roles');
        Config::set('entrust.foreign_keys.user', 'member_id');
        Config::set('entrust.user_table', 'members');

        $code = $this->render();

        $this->assertStringContainsString("Schema::create('user_roles'", $code);
        $this->assertStringContainsString("\$table->foreignId('member_id')\n                ->constrained('members')", $code);
    }

    public function test_it_uses_the_configured_user_key_type(): void
    {
        Config::set('entrust.user_key_type', 'uuid');
        $this->assertStringContainsString("\$table->foreignUuid('user_id')", $this->render());

        Config::set('entrust.user_key_type', 'ulid');
        $this->assertStringContainsString("\$table->foreignUlid('user_id')", $this->render());
    }
}
