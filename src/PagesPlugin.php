<?php

declare(strict_types=1);

namespace Magna\Pages;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Magna\Admin\Nav\NavGroup;
use Magna\Admin\Nav\NavItem;
use Magna\Blocks\BlockDefinition;
use Magna\Blocks\Contracts\GuardsDocumentEdits;
use Magna\Blocks\Contracts\ProvidesDocumentPreview;
use Magna\Blocks\DataSources\DataSource;
use Magna\Blocks\DynamicTags\DynamicTag;
use Magna\Blocks\Resolution\BlockDataResolver;
use Magna\Content\Entry;
use Magna\Content\Events\EntryDeleted;
use Magna\Content\Events\EntryPublished;
use Magna\Content\Events\EntryUnpublished;
use Magna\Content\Events\EntryUpdated;
use Magna\Contracts\RegistersAdminNavigation;
use Magna\Contracts\RegistersBlocks;
use Magna\Contracts\RegistersCommands;
use Magna\Contracts\RegistersDataSources;
use Magna\Contracts\RegistersDynamicTags;
use Magna\Contracts\RegistersSettingsPages;
use Magna\Frontend\Events\PublicContentChanged;
use Magna\Frontend\Events\PublicUrlsMoved;
use Magna\Pages\Blocks\CurrentYearTag;
use Magna\Pages\Blocks\DataSourceOptions;
use Magna\Pages\Blocks\EmbedBlockResolver;
use Magna\Pages\Blocks\LatestPagesSource;
use Magna\Pages\Blocks\LoopBlockResolver;
use Magna\Pages\Builder\LivewireEditGuard;
use Magna\Pages\Cache\PurgePageCache;
use Magna\Pages\Console\BlockCheckCommand;
use Magna\Pages\Console\E2eUserCommand;
use Magna\Pages\Console\InstallDemoCommand;
use Magna\Pages\Console\PruneCacheCommand;
use Magna\Pages\Console\PruneFixturesCommand;
use Magna\Pages\Console\SiteDiffCommand;
use Magna\Pages\Console\SiteExportCommand;
use Magna\Pages\Console\SiteSyncCommand;
use Magna\Pages\Console\ThemeAddonMakeCommand;
use Magna\Pages\Console\ThemeCheckCommand;
use Magna\Pages\Filament\Pages\ExperimentsPage;
use Magna\Pages\Filament\Pages\MenusPage;
use Magna\Pages\Filament\Pages\PagesIndexPage;
use Magna\Pages\Filament\Pages\PagesSettingsPage;
use Magna\Pages\Filament\Pages\ReviewQueuePage;
use Magna\Pages\Filament\Pages\StyleSchedulesPage;
use Magna\Pages\Listeners\RecordMovedUrlRedirects;
use Magna\Pages\Listeners\RecordSlugRenameRedirect;
use Magna\Pages\Menus\MenuOptions;
use Magna\Pages\Menus\NavBlockResolver;
use Magna\Pages\Render\DocumentHead;
use Magna\Pages\Seo\PagesSeoIntegration;
use Magna\Pages\SiteKit\SiteKit;
use Magna\Pages\SiteKit\ThemeKitImporter;
use Magna\Pages\SiteKit\ThemeKitRemover;
use Magna\Pages\SiteKit\ThemeKitUpdater;
use Magna\Pages\Themes\ThemePackageAudit;
use Magna\Plugins\Plugin;
use Magna\Settings\Events\SettingsSaved;
use Magna\Settings\GeneralSettings;
use Magna\Themes\ThemeAudit;
use Magna\Themes\ThemeContentImporter;
use Magna\Themes\ThemeContentRemover;
use Magna\Themes\ThemeContentUpdater;
use Magna\Themes\ThemeSettings;

/**
 * Entry point for the magna-cms/pages plugin — the rendered-frontend layer
 * (docs/magna-pages/ in the core repo is the full plan).
 *
 * Skeleton scope (Phase A item 5):
 *   - the `page` content type (schemas/page.json): title, slug, template,
 *     block document — drafts, revisions, locales inherited from core
 *   - site settings (PagesSettings + admin settings page): home page,
 *     maintenance mode. Host/URL facts stay in core UrlSettings —
 *     deliberately not duplicated here (10-REVIEW-RESOLUTIONS §A8).
 *
 * Routing, rendering, menus, and the builder land in the next Phase A items
 * on top of this skeleton.
 */
class PagesPlugin extends Plugin implements RegistersAdminNavigation, RegistersBlocks, RegistersCommands, RegistersDataSources, RegistersDynamicTags, RegistersSettingsPages
{
    /** @return list<DataSource> */
    public function dataSources(): array
    {
        // The plugin registers its own built-in source through the same
        // contract third-party plugins use — one wiring path, exercised
        // on every boot.
        return [app(LatestPagesSource::class)];
    }

    /** @return list<DynamicTag> */
    public function dynamicTags(): array
    {
        // Same one-wiring-path rule as dataSources().
        return [new CurrentYearTag];
    }

    /** @return list<class-string> */
    public function commands(): array
    {
        return [
            InstallDemoCommand::class,
            PruneCacheCommand::class,
            PruneFixturesCommand::class,
            E2eUserCommand::class,
            SiteExportCommand::class,
            SiteDiffCommand::class,
            SiteSyncCommand::class,
            ThemeCheckCommand::class,
            ThemeAddonMakeCommand::class,
            BlockCheckCommand::class,
        ];
    }

    public function boot(): void
    {
        $this->loadViewsFrom('resources/views', 'magna-pages');

        // Also expose this plugin's block views on the shared magna::
        // namespace so the standard block-view resolution chain
        // (theme::blocks.X → magna::blocks.X) finds them.
        $this->loadViewsFrom('resources/views', 'magna');

        // Auto-301 on page slug renames. The `updating` model event is the
        // one point where old AND new slug are both visible.
        Entry::updating(function (Entry $entry): void {
            app(RecordSlugRenameRedirect::class)->handle($entry);
        });

        // Dynamic data for the nav block flows through the shared resolve
        // seam, same as the core entries/text resolvers.
        app(BlockDataResolver::class)->register(app(NavBlockResolver::class));

        // The Loop block: plugin data sources onto pages.
        app(BlockDataResolver::class)->register(app(LoopBlockResolver::class));

        // The curated embed block: allowlisted providers only.
        app(BlockDataResolver::class)->register(app(EmbedBlockResolver::class));

        // Light up the core block editor's live-preview pane (§E1 contract
        // seam — core shows the pane only when this binding exists).
        app()->singleton(ProvidesDocumentPreview::class, ThemedDocumentPreview::class);

        // The site kit carries other plugins' entities too: whatever sections
        // core's contract wirer collected ride along. Resolved lazily — the
        // commands run long after every plugin has booted and contributed.
        app()->when(SiteKit::class)
            ->needs('$sections')
            ->give(fn ($app) => $app->bound('magna.site_kit.sections') ? $app->make('magna.site_kit.sections') : []);

        // Themes install with demo data: core asks for a ThemeContentImporter
        // and offers "Include demo content" only when one is bound. Guarded,
        // so this release still runs on a core that predates the contract.
        if (interface_exists(ThemeContentImporter::class)) {
            app()->bind(ThemeContentImporter::class, ThemeKitImporter::class);
        }

        // And theme UPDATES carry their content: what nobody edited follows
        // the theme, what an editor changed stays (ThemeKitUpdater). Guarded
        // the same way.
        if (interface_exists(ThemeContentUpdater::class)) {
            app()->bind(ThemeContentUpdater::class, ThemeKitUpdater::class);
        }

        // And a theme's demo content can be taken back out — on removal, on
        // a switch, or on request — untouched rows only (ThemeKitRemover).
        if (interface_exists(ThemeContentRemover::class)) {
            app()->bind(ThemeContentRemover::class, ThemeKitRemover::class);
        }

        // An uploaded theme is checked by the same auditor as
        // `magna:theme:check` before core places it.
        if (interface_exists(ThemeAudit::class)) {
            app()->bind(ThemeAudit::class, ThemePackageAudit::class);
        }

        // The head contract: one registry per process that other plugins add
        // <head> markup to (DocumentHead). Magna SEO is the first, wired by
        // its own bridge, which does nothing when SEO is not installed.
        if (! app()->bound(DocumentHead::class)) {
            app()->singleton(DocumentHead::class);
        }
        PagesSeoIntegration::register(app());

        // The structured editor honors the builder's document lock (§E2) —
        // two editors, one lock, neither can overwrite the other unseen.
        app()->singleton(
            GuardsDocumentEdits::class,
            LivewireEditGuard::class,
        );

        // Page-cache invalidation: content edits purge exactly that page.
        foreach ([
            EntryUpdated::class,
            EntryPublished::class,
            EntryUnpublished::class,
            EntryDeleted::class,
        ] as $event) {
            Event::listen($event, function (object $e): void {
                app(PurgePageCache::class)->handleEntryEvent($e);
            });
        }

        // A general setting can be baked into every cached page: the site name
        // is rendered into each title, so renaming the site from core's
        // settings screen would otherwise leave the old name on the public
        // site until the hour-long cache TTL expired. Core cannot flush this
        // cache — it is the plugin's — so it says what changed and the plugin
        // decides whether that matters.
        //
        // The theme group is here for a worse version of the same failure: the
        // cache key is the URL alone, so nothing about a cached page records
        // which theme drew it. Activating a theme therefore appeared to do
        // NOTHING — every cached URL kept serving the old theme's HTML for up
        // to an hour — and editing a theme's stylesheet had no visible effect
        // either, which makes theme development feel broken rather than slow.
        //
        // And Magna SEO's group ('seo', spelled out so this never loads an SEO
        // class): its settings are printed into every page's head. SEO 1.2+
        // also says so itself through PublicContentChanged; this covers an
        // older SEO, and a second flush costs nothing.
        Event::listen(SettingsSaved::class, function (SettingsSaved $e): void {
            if (in_array($e->group, [GeneralSettings::group(), ThemeSettings::group(), 'seo'], true)) {
                app(PurgePageCache::class)->flushSite();
            }
        });

        // Other plugins' public content and URLs (core 1.6.2 events): the
        // plugin that owns the content says what changed or moved; this
        // plugin owns the cache and the redirect table.
        Event::listen(PublicContentChanged::class, function (PublicContentChanged $e): void {
            app(PurgePageCache::class)->handlePublicContentChanged($e);
        });
        Event::listen(PublicUrlsMoved::class, function (PublicUrlsMoved $e): void {
            app(RecordMovedUrlRedirects::class)->handle($e);
        });

        // Expired pages_cache rows are dead weight after their TTL — sweep
        // hourly. Same deferred-Schedule pattern as core's prune commands
        // (a plugin is not a ServiceProvider, so the callAfterResolving
        // helper is spelled out here): no-op unless the scheduler runs.
        $wire = function (Schedule $schedule): void {
            $schedule->command('magna:pages:cache-prune')->hourly();
        };
        if (app()->resolved(Schedule::class)) {
            $wire(app(Schedule::class));
        } else {
            app()->afterResolving(Schedule::class, $wire);
        }
    }

    /** @return list<BlockDefinition> */
    public function blocks(): array
    {
        return [
            BlockDefinition::fromArray([
                'handle' => 'loop',
                'label' => 'Loop',
                'icon' => 'blocks:repeat',
                'category' => 'dynamic',
                'fields' => [
                    ['handle' => 'heading', 'type' => 'text', 'label' => 'Heading', 'required' => false],
                    [
                        'handle' => 'source',
                        'type' => 'select',
                        'label' => 'Data source',
                        'required' => true,
                        'optionsFrom' => DataSourceOptions::class,
                    ],
                    ['handle' => 'limit', 'type' => 'number', 'label' => 'Items', 'required' => false, 'default' => 6],
                    // Pages only where the source can serve them; `?page=N`
                    // is shared by every paginated block on one page.
                    [
                        'handle' => 'pagination',
                        'type' => 'select',
                        'label' => 'Pagination',
                        'required' => false,
                        'default' => 'none',
                        'options' => ['none' => 'None', 'pages' => 'Pages'],
                    ],
                ],
            ]),
            BlockDefinition::fromArray([
                'handle' => 'embed',
                'label' => 'Embed',
                'icon' => 'blocks:video',
                'category' => 'media',
                'fields' => [
                    ['handle' => 'url', 'type' => 'link', 'label' => 'Video URL', 'required' => true],
                    ['handle' => 'caption', 'type' => 'text', 'label' => 'Caption', 'required' => false],
                ],
            ]),
            BlockDefinition::fromArray([
                'handle' => 'locale-switcher',
                'label' => 'Language switcher',
                'icon' => 'core:globe',
                'category' => 'site',
                'fields' => [],
            ]),
            BlockDefinition::fromArray([
                'handle' => 'nav',
                'label' => 'Navigation',
                'icon' => 'blocks:menu',
                'category' => 'site',
                'fields' => [
                    [
                        'handle' => 'menu',
                        'type' => 'select',
                        'label' => 'Menu',
                        'required' => true,
                        'optionsFrom' => MenuOptions::class,
                    ],
                ],
            ]),
        ];
    }

    public function adminNavigation(): NavGroup
    {
        return NavGroup::make('Site', icon: 'heroicon-o-globe-alt')->items([
            NavItem::page('Pages', route: 'filament.admin.pages.pages-index')
                ->can('pages.content'),
            NavItem::page('Review queue', route: 'filament.admin.pages.pages-review-queue')
                ->can('pages.publish'),
            NavItem::page('Experiments', route: 'filament.admin.pages.pages-experiments')
                ->can('pages.publish'),
            NavItem::page('Scheduled design', route: 'filament.admin.pages.pages-style-schedules')
                ->can('pages.design'),
            NavItem::page('Menus', route: 'filament.admin.pages.pages-menus')
                ->can('pages.settings'),
            NavItem::page('Site settings', route: 'filament.admin.pages.pages-settings')
                ->can('pages.settings'),
        ]);
    }

    /** @return list<class-string> */
    public function settingsPages(): array
    {
        // First entry is what the Installed Plugins screen's "Settings"
        // button links to — keep the settings page first.
        return [PagesSettingsPage::class, MenusPage::class, PagesIndexPage::class, ReviewQueuePage::class, ExperimentsPage::class, StyleSchedulesPage::class];
    }
}
