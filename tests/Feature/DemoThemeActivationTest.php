<?php

declare(strict_types=1);

namespace Magna\Pages\Tests\Feature;

use Illuminate\Support\Facades\File;
use Magna\Testing\PluginTestCase;
use Magna\Themes\ThemeSettings;

/**
 * The demo command activates Launch by its manifest name. A wrong name is
 * silent otherwise: the command reports the theme as not installed and
 * succeeds.
 */
final class DemoThemeActivationTest extends PluginTestCase
{
    protected string $plugin = 'magna-cms/pages';

    private string $themes;

    protected function setUp(): void
    {
        parent::setUp();

        $this->themes = storage_path('framework/testing/demo-themes-'.uniqid());
        File::ensureDirectoryExists($this->themes);
        config(['magna.themes_path' => $this->themes]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->themes);

        parent::tearDown();
    }

    public function test_demo_activates_launch_when_installed(): void
    {
        File::ensureDirectoryExists($this->themes.'/magna-cms/launch');
        File::put($this->themes.'/magna-cms/launch/theme.json', json_encode([
            'name' => 'magna-cms/launch',
            'displayName' => 'Launch',
            'version' => '1.0.0',
        ]));

        $this->artisan('magna:pages:demo')
            ->expectsOutputToContain('Activated the Launch theme.')
            ->assertSuccessful();

        $this->assertSame('magna-cms/launch', ThemeSettings::get()->active);
    }

    public function test_demo_still_succeeds_without_launch(): void
    {
        $this->artisan('magna:pages:demo')
            ->expectsOutputToContain('Launch theme not installed')
            ->assertSuccessful();

        $this->assertNull(ThemeSettings::get()->active);
    }
}
