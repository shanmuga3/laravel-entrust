<?php

namespace Shanmuga\LaravelEntrust\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Shanmuga\LaravelEntrust\Facades\LaravelEntrustFacade;
use Shanmuga\LaravelEntrust\Tests\TestCase;

class BladeDirectivesTest extends TestCase
{
    public function test_directives_call_the_facade_by_its_full_class_name(): void
    {
        $compiled = Blade::compileString("@role('admin') yes @endrole");

        $this->assertStringContainsString(
            '\\Shanmuga\\LaravelEntrust\\Facades\\LaravelEntrustFacade::hasRole(\'admin\')',
            $compiled
        );
        $this->assertStringNotContainsString('(\\LaravelEntrust::', $compiled);
    }

    public function test_role_directives(): void
    {
        LaravelEntrustFacade::shouldReceive('hasRole')->with('admin')->andReturn(false);
        LaravelEntrustFacade::shouldReceive('hasRole')->with('editor')->andReturn(true);

        $html = Blade::render("@role('admin')\nA\n@elseifrole('editor')\nE\n@elserole\nX\n@endrole");

        $this->assertSame('E', trim($html));
    }

    public function test_permission_directives(): void
    {
        LaravelEntrustFacade::shouldReceive('can')->with('create-post')->andReturn(false);
        LaravelEntrustFacade::shouldReceive('can')->with('edit-post')->andReturn(false);

        $html = Blade::render("@permission('create-post')\nC\n@elseifpermission('edit-post')\nE\n@elsepermission\nR\n@endpermission");

        $this->assertSame('R', trim($html));
    }

    public function test_ability_directive(): void
    {
        LaravelEntrustFacade::shouldReceive('ability')->with('admin,owner', 'create-post')->andReturn(true);

        $html = Blade::render("@ability('admin,owner', 'create-post')\nOK\n@endability");

        $this->assertSame('OK', trim($html));
    }
}
