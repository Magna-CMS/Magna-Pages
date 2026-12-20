<?php

declare(strict_types=1);

namespace Magna\Pages\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Magna\Pages\Cache\PageCacheWriter;
use Magna\Testing\PluginTestCase;

/**
 * An expiry that has already passed — a scheduled change whose scheduler
 * has not run yet — must not be stored with a one-second life and reported
 * as "miss" on every request. The writer declines, and the response says
 * "bypass", which is what is actually happening.
 */
final class PageCacheExpiryTest extends PluginTestCase
{
    protected string $plugin = 'magna-cms/pages';

    public function test_an_expiry_already_in_the_past_is_not_stored(): void
    {
        $stored = $this->app->make(PageCacheWriter::class)
            ->store('/past', '<html></html>', ['site:pages'], [], now()->subMinute());

        $this->assertFalse($stored);
        $this->assertSame(0, DB::table('pages_cache')->where('url', '/past')->count());
    }

    public function test_a_future_expiry_is_stored_until_that_moment(): void
    {
        $stored = $this->app->make(PageCacheWriter::class)
            ->store('/future', '<html></html>', ['site:pages'], [], now()->addMinutes(10));

        $this->assertTrue($stored);
        $row = DB::table('pages_cache')->where('url', '/future')->first();
        $this->assertNotNull($row);
        $this->assertTrue(now()->addMinutes(9)->lessThan($row->expires_at));
    }
}
