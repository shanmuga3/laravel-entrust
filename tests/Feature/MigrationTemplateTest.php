<?php

namespace Shanmuga\LaravelEntrust\Tests\Feature;

use Illuminate\Support\Facades\Config;
use Shanmuga\LaravelEntrust\Tests\TestCase;

class MigrationTemplateTest extends TestCase
{
    private function render(): string
    {
        return view('laravel-entrust::migration')
            ->with(['entrust' => Config::get('entrust'), 'class' => 'LaravelEntrustSetupTables'])
            ->render();
    }

    public function test_it_imports_the_schema_facade(): void
    {
        $this->assertStringContainsString('use Illuminate\\Support\\Facades\\Schema;', $this->render());
    }

    public function test_it_uses_the_configured_table_and_key_names(): void
    {
        Config::set('entrust.tables.role_user', 'user_roles');
        Config::set('entrust.foreign_keys.user', 'member_id');

        $code = $this->render();

        $this->assertStringContainsString("Schema::create('user_roles'", $code);
        $this->assertStringContainsString("unsignedBigInteger('member_id')", $code);
    }
}
