<?php

declare(strict_types=1);

namespace Magna\Pages\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Magna\Pages\Builder\Pattern;
use Magna\Pages\PagesSettings;
use Magna\Pages\SiteKit\SiteKit;
use Magna\Settings\SettingsRepository;
use Magna\Testing\PluginTestCase;

/**
 * magna:site:diff must preview everything magna:site:sync writes — patterns
 * and settings included — and say "Nothing to apply." only when it is true.
 */
final class SiteDiffPatternsSettingsTest extends PluginTestCase
{
    protected string $plugin = 'magna-cms/pages';

    /** @return array<string, mixed> */
    private function section(string $text): array
    {
        return [
            'id' => 'sec-1', 'type' => 'section', 'settings' => [],
            'columns' => [[
                'id' => 'col-1', 'span' => 12, 'settings' => [],
                'blocks' => [['id' => 'h-1', 'block' => 'heading', 'settings' => [], 'data' => ['text' => $text]]],
            ]],
        ];
    }

    /** @return array<string, mixed> */
    private function kit(string $patternText, bool $maintenance): array
    {
        return [
            'format' => 'magna-site-kit',
            'version' => SiteKit::VERSION,
            'pages' => [], 'templates' => [], 'menus' => [],
            'patterns' => [['name' => 'Hero', 'kind' => 'section', 'document' => $this->section($patternText)]],
            'settings' => ['maintenance_mode' => $maintenance, 'collection_mounts' => []],
        ];
    }

    private function runDiff(array $kit): string
    {
        $path = tempnam(sys_get_temp_dir(), 'kit');
        file_put_contents($path, json_encode($kit));

        try {
            Artisan::call('magna:site:diff', ['path' => $path]);
        } finally {
            unlink($path);
        }

        return Artisan::output();
    }

    public function test_changed_pattern_and_setting_show_in_diff(): void
    {
        Pattern::query()->create(['name' => 'Hero', 'kind' => 'section', 'document' => $this->section('Old')]);

        $output = $this->runDiff($this->kit('New', true));

        $this->assertStringContainsString('patterns', $output);
        $this->assertMatchesRegularExpression('/changed\s+Hero/', $output);
        $this->assertMatchesRegularExpression('/changed\s+maintenance_mode/', $output);
        $this->assertStringNotContainsString('Nothing to apply.', $output);
    }

    public function test_new_pattern_is_added_and_local_only_is_reported(): void
    {
        Pattern::query()->create(['name' => 'Footer', 'kind' => 'section', 'document' => $this->section('F')]);

        $output = $this->runDiff($this->kit('New', false));

        $this->assertMatchesRegularExpression('/added\s+Hero/', $output);
        $this->assertMatchesRegularExpression('/localOnly\s+Footer/', $output);
    }

    public function test_untouched_kit_reports_nothing_to_apply(): void
    {
        Pattern::query()->create(['name' => 'Hero', 'kind' => 'section', 'document' => $this->section('Same')]);
        $settings = PagesSettings::get();
        $settings->maintenance_mode = true;
        $this->app->make(SettingsRepository::class)->persist($settings);

        $output = $this->runDiff($this->kit('Same', true));

        $this->assertStringContainsString('Nothing to apply.', $output);
    }
}
