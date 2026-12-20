<?php

declare(strict_types=1);

namespace Magna\Pages\Tests\Feature;

use Magna\Admin\PanelSettings;
use Magna\Content\Entry;
use Magna\Content\EntryManager;
use Magna\Pages\PagesSettings;
use Magna\Pages\Render\NavigationFeedback;
use Magna\Pages\Render\PageRenderer;
use Magna\Settings\SettingsRepository;
use Magna\Testing\PluginTestCase;
use Magna\Users\User;

/**
 * The navigation-feedback snippet: every rendered guest document carries the
 * top progress bar and the prefetch machinery (Speculation Rules + hover
 * fallback), the site setting turns both off together, the builder canvas
 * never sees it, and the panel path is excluded from prefetching when the
 * panel has one.
 */
final class NavigationFeedbackTest extends PluginTestCase
{
    protected string $plugin = 'magna-cms/pages';

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = User::factory()->create();
    }

    private function page(string $slug): Entry
    {
        $manager = $this->app->make(EntryManager::class);

        $entry = $manager->create('page', [
            'title' => 'A Page',
            'slug' => $slug,
            'blocks_data' => [[
                'id' => 'sec-'.$slug, 'type' => 'section', 'settings' => [],
                'columns' => [[
                    'id' => 'col-'.$slug, 'span' => 12, 'settings' => [],
                    'blocks' => [['id' => 'blk-'.$slug, 'block' => 'heading', 'settings' => [], 'data' => ['text' => 'On the page']]],
                ]],
            ]],
        ], $this->author->id);

        return $manager->publish($entry, actorId: $this->author->id);
    }

    private function render(Entry $entry, bool $builderMode = false, bool $withParts = true): string
    {
        $this->app->forgetInstance(PageRenderer::class);

        return $this->app->make(PageRenderer::class)->render($entry, $builderMode, $withParts);
    }

    public function test_a_rendered_guest_page_carries_the_bar_and_both_prefetch_layers(): void
    {
        $html = $this->render($this->page('with-feedback'));

        // The bar: style, element, and the class the script toggles.
        $this->assertStringContainsString('magna-loadbar', $html);
        $this->assertStringContainsString('<div class="magna-loadbar" aria-hidden="true"></div>', $html);
        $this->assertStringContainsString('magna-loading', $html);

        // Native prefetch: a Speculation Rules block, moderate eagerness,
        // same-origin pages only, asset links excluded.
        $this->assertStringContainsString('<script type="speculationrules">', $html);
        $this->assertStringContainsString('"eagerness":"moderate"', $html);
        $this->assertStringContainsString('"href_matches":"/*"', $html);
        $this->assertStringContainsString('/*.pdf', $html);
        $this->assertStringContainsString('a[download]', $html);

        // The fallback for browsers without Speculation Rules.
        $this->assertStringContainsString('HTMLScriptElement.supports', $html);
        $this->assertStringContainsString('l.rel="prefetch"', $html);

        // Inside the document, not after it.
        $bodyEnd = strripos($html, '</body>');
        $this->assertNotFalse($bodyEnd);
        $this->assertLessThan($bodyEnd, strpos($html, 'magna-loadbar'));
    }

    public function test_a_theme_layout_without_a_closing_body_still_gets_the_snippet(): void
    {
        // A theme cannot lose the feedback by writing a sloppy layout.
        $html = $this->app->make(NavigationFeedback::class)->inject('<html><body><p>No closing tags');

        $this->assertStringStartsWith('<html><body><p>No closing tags', $html);
        $this->assertStringContainsString('magna-loadbar', $html);
        $this->assertStringContainsString('speculationrules', $html);
    }

    public function test_the_bar_shows_in_the_click_frame_without_a_fade_in(): void
    {
        $html = $this->app->make(NavigationFeedback::class)->inject('<body></body>');

        $this->assertStringContainsString('html.magna-loading .magna-loadbar{opacity:1;transition:none}', $html);
        // Started synchronously inside the click listener, not on a later event.
        $this->assertMatchesRegularExpression('/addEventListener\("click",function\(e\)\{.*if\(navigable\(a\)\)start\(\);/s', $html);
    }

    public function test_the_site_setting_turns_bar_and_prefetch_off_together(): void
    {
        $settings = PagesSettings::get();
        $settings->navigation_feedback = false;
        $this->app->make(SettingsRepository::class)->persist($settings);

        $html = $this->render($this->page('opted-out'));

        $this->assertStringNotContainsString('magna-loadbar', $html);
        $this->assertStringNotContainsString('speculationrules', $html);
        $this->assertStringNotContainsString('l.rel="prefetch"', $html);
    }

    public function test_the_builder_canvas_never_gets_the_snippet(): void
    {
        $html = $this->render($this->page('in-builder'), builderMode: true);

        $this->assertStringNotContainsString('magna-loadbar', $html);
        $this->assertStringNotContainsString('speculationrules', $html);
    }

    public function test_a_bare_template_document_never_gets_the_snippet(): void
    {
        $html = $this->render($this->page('bare-part'), withParts: false);

        $this->assertStringNotContainsString('magna-loadbar', $html);
        $this->assertStringNotContainsString('speculationrules', $html);
    }

    public function test_prefetch_excludes_the_panel_path_when_the_panel_has_one(): void
    {
        config()->set('magna.installed_override', true);

        $panel = PanelSettings::get();
        $panel->admin_prefix = true;
        $this->app->make(SettingsRepository::class)->persist($panel);

        $html = $this->render($this->page('panel-moved'));

        $this->assertStringContainsString('"href_matches":["/admin","/admin/*"]', $html);
        // The behaviour script's own exclusion follows the same path.
        $this->assertStringContainsString('panel="/admin"', $html);
    }

    public function test_prefetch_excludes_nothing_extra_while_the_panel_owns_the_root(): void
    {
        $html = $this->render($this->page('panel-at-root'));

        $this->assertStringNotContainsString('"/admin"', $html);
        $this->assertStringContainsString('panel=""', $html);
    }
}
