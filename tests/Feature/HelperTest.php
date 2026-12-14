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
        $this->assertSame('fresh', Helper::remember('tag', 'key', fn () => 'fresh'));
    }
}
