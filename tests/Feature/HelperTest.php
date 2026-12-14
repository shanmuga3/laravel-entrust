<?php

namespace Shanmuga\LaravelEntrust\Tests\Feature;

use Shanmuga\LaravelEntrust\Helpers\Helper;
use Shanmuga\LaravelEntrust\Tests\TestCase;

class HelperTest extends TestCase
{
    public function test_standardize(): void
    {
        $this->assertSame('admin', Helper::standardize('admin'));
        $this->assertSame(['admin'], Helper::standardize('admin', true));
        $this->assertSame(['admin', 'owner'], Helper::standardize('admin|owner'));
        $this->assertSame(['a', 'b'], Helper::standardize(['a', 'b']));
        $this->assertNull(Helper::standardize(null));
        $this->assertSame([], Helper::standardize(null, true));
    }

    public function test_cache_can_be_disabled(): void
    {
        $this->assertTrue(Helper::cacheEnabled());

        config(['entrust.cache.enabled' => false]);

        $this->assertFalse(Helper::cacheEnabled());
        $this->assertSame('fresh', Helper::remember('key', fn () => 'fresh'));
        $this->assertFalse(cache()->has('key'));
    }

    public function test_remember_and_forget_work_on_a_store_without_tags(): void
    {
        config(['cache.default' => 'file', 'cache.stores.file.path' => sys_get_temp_dir().'/entrust-cache-test']);
        cache()->forget('entrust:test');

        $this->assertSame(1, Helper::remember('entrust:test', fn () => 1));
        $this->assertSame(1, Helper::remember('entrust:test', fn () => 2));

        Helper::forget('entrust:test');

        $this->assertSame(3, Helper::remember('entrust:test', fn () => 3));
        Helper::forget('entrust:test');
    }

    public function test_cache_keys(): void
    {
        $this->assertSame('entrust:users:7:roles', Helper::userRolesKey('users', 7));
        $this->assertSame('entrust:roles:3:permissions', Helper::rolePermissionsKey(3));
    }
}
