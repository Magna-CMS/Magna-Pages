<?php

declare(strict_types=1);

namespace Magna\Pages\Tests\Feature;

use Illuminate\Support\Facades\File;
use Magna\Pages\Themes\ThemeAuditor;
use Magna\Testing\PluginTestCase;

/**
 * Core silently treats an unknown theme.json `type` as a plain theme, which
 * drops `extends`/`pairsWith`. The audit warns instead of core throwing.
 */
final class ThemeTypeWarningTest extends PluginTestCase
{
    protected string $plugin = 'magna-cms/pages';

    private string $theme;

    protected function setUp(): void
    {
        parent::setUp();

        $this->theme = storage_path('framework/testing/type-theme-'.uniqid());
        File::ensureDirectoryExists($this->theme.'/views/system');
        File::put($this->theme.'/views/system/layout.blade.php', '<head>{!! $headHtml !!}</head>');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->theme);

        parent::tearDown();
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return list<string>
     */
    private function warningsFor(array $extra): array
    {
        File::put($this->theme.'/theme.json', json_encode(['name' => 'acme/typed', 'displayName' => 'Typed', 'version' => '1.0.0'] + $extra));

        return array_values(array_column(array_filter(
            $this->app->make(ThemeAuditor::class)->auditDirectory($this->theme),
            static fn (array $finding): bool => $finding['level'] === 'warning' && str_contains($finding['message'], 'not recognised'),
        ), 'message'));
    }

    public function test_unknown_type_warns(): void
    {
        $this->assertSame(
            ["theme.json type 'addon' is not recognised; treated as magna-theme (use magna-theme-addon for addons)."],
            $this->warningsFor(['type' => 'addon']),
        );
    }

    public function test_known_or_absent_type_is_silent(): void
    {
        $this->assertSame([], $this->warningsFor([]));
        $this->assertSame([], $this->warningsFor(['type' => 'magna-theme']));
        $this->assertSame([], $this->warningsFor(['type' => 'magna-theme-addon', 'extends' => 'acme/base']));
    }
}
