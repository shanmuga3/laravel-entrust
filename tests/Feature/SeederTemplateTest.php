<?php

namespace Shanmuga\LaravelEntrust\Tests\Feature;

use Shanmuga\LaravelEntrust\Tests\TestCase;

class SeederTemplateTest extends TestCase
{
    private function render(): string
    {
        return view('laravel-entrust::seeder')->with([
            'role' => config('entrust.models.role'),
            'permission' => config('entrust.models.permission'),
            'user' => config('entrust.user_model'),
        ])->render();
    }

    public function test_the_generated_code_is_valid_php(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'entrust').'.php';
        file_put_contents($path, $this->render());

        exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($path), $output, $status);
        unlink($path);

        $this->assertSame(0, $status, implode("\n", $output));
    }

    public function test_it_never_truncates_the_users_table_and_does_not_truncate_by_default(): void
    {
        $code = $this->render();

        $this->assertStringNotContainsString("DB::table('users')", $code);
        $this->assertStringContainsString("if (config('entrust_seeder.truncate_tables'))", $code);
        $this->assertFalse(config('entrust_seeder.truncate_tables'));
        $this->assertSame([], config('entrust_seeder.user_roles'));
    }
}
