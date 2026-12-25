<?php

declare(strict_types=1);

namespace Magna\Pages\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Magna\Pages\Experiments\ExperimentStat;
use Magna\Testing\PluginTestCase;

/**
 * The beacon is CSRF-exempt, so a script could replay it to inflate a
 * variant's counts. One visitor now counts once per variant and event per
 * day, and the route's throttle is the second layer.
 */
final class ExperimentTrackDedupeTest extends PluginTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->enablePlugin('magna-cms/pages');
        Cache::flush();
        ExperimentStat::query()->create(['experiment' => 'hero', 'variant' => 'a']);
    }

    private function beacon(string $event, string $agent = 'agent-one'): void
    {
        $this->withHeader('User-Agent', $agent)
            ->post('/pages-experiments/track', ['experiment' => 'hero', 'variant' => 'a', 'event' => $event])
            ->assertNoContent();
    }

    public function test_a_replayed_beacon_counts_once_per_visitor(): void
    {
        $this->beacon('exposure');
        $this->beacon('exposure');
        $this->beacon('exposure');
        $this->beacon('conversion');
        $this->beacon('conversion');

        $stat = ExperimentStat::query()->where('experiment', 'hero')->firstOrFail();

        $this->assertSame(1, (int) $stat->exposures);
        $this->assertSame(1, (int) $stat->conversions);
    }

    public function test_different_visitors_each_count(): void
    {
        $this->beacon('exposure', 'agent-one');
        $this->beacon('exposure', 'agent-two');

        $this->assertSame(2, (int) ExperimentStat::query()->where('experiment', 'hero')->firstOrFail()->exposures);
    }

    public function test_the_route_is_throttled(): void
    {
        $route = Route::getRoutes()->match(Request::create('/pages-experiments/track', 'POST'));

        $this->assertContains('Illuminate\Routing\Middleware\ThrottleRequests:30,1', app('router')->gatherRouteMiddleware($route));
    }
}
