<?php

declare(strict_types=1);

namespace Magna\Pages\Tests\Feature;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Magna\Testing\PluginTestCase;

/**
 * The A/B tracking beacon is posted by pages that may come from a shared
 * cache, by guests with no session and so no CSRF token. Its route must be
 * exempt from the forgery check the web group really registers.
 *
 * Laravel switches that check off under unit tests, so this test puts back a
 * copy that runs. Without that, the test would pass whatever the route said.
 */
final class ExperimentTrackCsrfTest extends PluginTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->enablePlugin('magna-cms/pages');

        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });

        Route::middleware('web')->post('/_test/forgery-guarded', fn () => 'ok');
    }

    public function test_the_forgery_check_is_live_in_this_test(): void
    {
        $this->post('/_test/forgery-guarded')->assertStatus(419);
    }

    public function test_a_guest_without_a_token_reaches_the_tracking_route(): void
    {
        $this->post('/pages-experiments/track', [
            'experiment' => 'hero',
            'variant' => 'a',
            'event' => 'view',
        ])->assertNoContent();
    }
}
