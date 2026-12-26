<?php

declare(strict_types=1);

namespace Magna\Pages\Tests\Feature;

use Magna\Pages\Builder\Pattern;
use Magna\Pages\PagesSettings;
use Magna\Pages\SiteKit\SiteKit;
use Magna\Settings\SettingsRepository;
use Magna\Testing\PluginTestCase;

/**
 * magna:site:diff must predict magna:site:sync. Sync also upserts patterns
 * and settings, so the diff has to report them, and may only say "Nothing to
 * apply." when a sync would change nothing.
 */
final class SiteKitDiffTest extends PluginTestCase
{
    protected string $plugin = 'magna-cms/pages';

    /** @return array<string, mixed> */
    private function document(string $text): array
    {
        return ['id' => 'sec-1', 'type' => 'section', 'settings' => [], 'columns' => [[
            'id' => 'col-1', 'span' => 12, 'settings' => [],
            'blocks' => [['id' => 'b-1', 'block' => 'heading', 'settings' => [], 'data' => ['text' => $text]]],
        ]]];
    }

    /** @return array<string, mixed> */
    private function kit(): array
    {
        return $this->app->make(SiteKit::class)->build();
    }

    /** @return array<string, array<string, list<string>>> */
    private function diff(array $kit): array
    {
        return $this->app->make(SiteKit::class)->diff($kit);
    }

    public function test_a_kit_taken_from_this_site_reports_nothing(): void
    {
        Pattern::query()->create(['name' => 'Hero', 'kind' => Pattern::KIND_SECTION, 'document' => $this->document('Hi')]);

        $diff = $this->diff($this->kit());

        $this->assertSame(['added' => [], 'changed' => [], 'localOnly' => []], $diff['patterns']);
        $this->assertSame(['added' => [], 'changed' => [], 'localOnly' => []], $diff['settings']);
    }

    public function test_a_changed_and_a_new_pattern_are_reported(): void
    {
        Pattern::query()->create(['name' => 'Hero', 'kind' => Pattern::KIND_SECTION, 'document' => $this->document('Hi')]);
        Pattern::query()->create(['name' => 'Local only', 'kind' => Pattern::KIND_SECTION, 'document' => $this->document('Mine')]);

        $kit = $this->kit();
        $kit['patterns'] = [
            ['name' => 'Hero', 'kind' => Pattern::KIND_SECTION, 'document' => $this->document('Hello there')],
            ['name' => 'Footer', 'kind' => Pattern::KIND_SECTION, 'document' => $this->document('Bye')],
        ];

        $patterns = $this->diff($kit)['patterns'];

        $this->assertSame(['Hero'], $patterns['changed']);
        $this->assertSame(['Footer'], $patterns['added']);
        $this->assertSame(['Local only'], $patterns['localOnly']);
    }

    public function test_changed_settings_are_reported(): void
    {
        $kit = $this->kit();
        $kit['settings']['maintenance_mode'] = true;
        $kit['settings']['collection_mounts'] = [['type' => 'article', 'prefix' => 'news']];

        $this->assertSame(['maintenance_mode', 'collection_mounts'], $this->diff($kit)['settings']['changed']);

        $settings = PagesSettings::get();
        $settings->maintenance_mode = true;
        $settings->collection_mounts = [['type' => 'article', 'prefix' => 'news']];
        $this->app->make(SettingsRepository::class)->persist($settings);

        $this->assertSame([], $this->diff($kit)['settings']['changed']);
    }

    public function test_the_command_only_says_nothing_to_apply_when_sync_would_change_nothing(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'kit');
        $this->assertIsString($path);

        try {
            file_put_contents($path, json_encode($this->kit()));
            $this->artisan('magna:site:diff', ['path' => $path])->expectsOutput('Nothing to apply.')->assertSuccessful();

            $kit = $this->kit();
            $kit['patterns'] = [['name' => 'Hero', 'kind' => Pattern::KIND_SECTION, 'document' => $this->document('Hi')]];
            $kit['settings']['maintenance_mode'] = true;
            file_put_contents($path, json_encode($kit));

            $this->artisan('magna:site:diff', ['path' => $path])
                ->expectsOutputToContain('2 item(s) would be applied by magna:site:sync.')
                ->assertSuccessful();
        } finally {
            @unlink($path);
        }
    }
}
