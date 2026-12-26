<?php

declare(strict_types=1);

namespace Magna\Pages\Filament\Pages;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Gate;
use Magna\Admin\Resources\EntryResource;
use Magna\Content\Entry;
use Magna\Content\EntryManager;
use Magna\Content\Exceptions\SchemaException;
use Magna\Pages\Builder\ApprovalManager;
use Magna\Pages\Builder\ChromeStarter;
use Magna\Pages\Cache\PageCache;
use Magna\Pages\Filament\PageTree;
use Magna\Settings\LocalizationSettings;

/**
 * The Pages screen: every page on the site, with the three doors an editor
 * actually wants — open the visual builder, edit the fields, create a new
 * page. The generic Content > Page resource still exists; this screen is
 * the site-centric view of the same entries, living where Menus and Site
 * settings already do.
 */
class PagesIndexPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-duplicate';

    protected static string|\UnitEnum|null $navigationGroup = 'Site';

    protected static ?string $navigationLabel = 'Pages';

    protected static ?string $title = 'Pages';

    protected static ?string $slug = 'pages-index';

    protected static ?int $navigationSort = -1;

    protected string $view = 'magna-pages::filament.pages-index';

    public string $newPageTitle = '';

    public string $newPartTitle = '';

    /**
     * What the new part is FOR: generic, or the site's header or footer.
     *
     * Asked at creation rather than left to be set later, because a part
     * with no role is invisible to the chrome pickers — a header nobody
     * can choose is a header nobody made.
     */
    public string $newPartRole = 'generic';

    /** Narrows the page list. Templates live below it, so its length matters. */
    public string $pageSearch = '';

    /**
     * How many pages the shortcut list shows.
     *
     * A shortcut to recent work, deliberately — the full index is the
     * entry resource, which paginates and sorts properly.
     */
    private const PAGE_LIMIT = 25;

    public string $newPopupTitle = '';

    /**
     * Up to this many pages, the unsearched list is the whole site as a
     * tree an editor can drag pages around in; past it, the bounded
     * recent-work list below, because a tree with a hole in it misleads.
     */
    private const TREE_LIMIT = 300;

    /** The page the "Move under…" bar is moving, when it is open. */
    public ?string $movingPageId = null;

    /** Where the "Move under…" bar will put it: a page id, or '' for the top level. */
    public string $moveTargetId = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('pages.content') ?? false;
    }

    /**
     * Create a draft page from a title alone and jump straight into the
     * builder — the shortest path from "I need a page" to editing it.
     */
    public function createPage(EntryManager $entries): void
    {
        $title = trim($this->newPageTitle);
        if ($title === '') {
            Notification::make()->title('Give the page a title first.')->warning()->send();

            return;
        }

        $entry = $entries->create('page', [
            'title' => $title,
            'blocks_data' => [],
        ], auth()->id() !== null ? (string) auth()->id() : null);

        $this->redirect(url('/pages-builder/edit/'.$entry->getKey()));
    }

    /**
     * Re-parent a page: the drop target of a drag on the tree, and the
     * "Move under…" bar's action. A null or empty parent is the top level.
     *
     * The path rebuild, the descendants' paths, and the old URLs' 301s are
     * all EntryManager's (HierarchyMaintainer + the rename listener); a
     * cycle or a URL collision comes back as the reason, not an error page.
     */
    public function movePage(string $id, ?string $parentId, EntryManager $entries): void
    {
        Gate::authorize('content.page.update');

        /** @var Entry|null $page */
        $page = Entry::type('page')->find($id);
        $parentId = $parentId === '' ? null : $parentId;
        if ($page === null || $page->parent_id === $parentId) {
            $this->cancelMove();

            return;
        }

        try {
            $entries->update($page, ['parent_id' => $parentId], auth()->id() !== null ? (string) auth()->id() : null);
        } catch (SchemaException $e) {
            Notification::make()->title('Could not move the page')->body($e->getMessage())->danger()->send();

            return;
        }

        $this->cancelMove();

        Notification::make()
            ->title('Moved: now at /'.$page->path)
            ->body('Links to the old address redirect here.')
            ->success()
            ->send();
    }

    /** Open the "Move under…" bar for one page — the drag-free way to nest. */
    public function startMove(string $id): void
    {
        $this->movingPageId = $id;
        $page = Entry::type('page')->find($id);
        $this->moveTargetId = $page instanceof Entry ? (string) ($page->parent_id ?? '') : '';
    }

    public function cancelMove(): void
    {
        $this->movingPageId = null;
        $this->moveTargetId = '';
    }

    public function confirmMove(EntryManager $entries): void
    {
        if ($this->movingPageId !== null) {
            $this->movePage($this->movingPageId, $this->moveTargetId, $entries);
        }
    }

    /**
     * Create a template part (slug "header"/"footer" are the live slots)
     * and open it in the builder — Customize-header in two clicks.
     */
    public function createPart(EntryManager $entries): void
    {
        $title = trim($this->newPartTitle);
        if ($title === '') {
            Notification::make()->title('Give the template a title first.')->warning()->send();

            return;
        }

        $role = in_array($this->newPartRole, ['generic', 'header', 'footer'], true)
            ? $this->newPartRole
            : 'generic';

        $entry = $entries->create('pages_template', [
            'title' => $title,
            'kind' => 'part',
            'role' => $role,
            // Chrome starts from a starter, the same one the builder's own
            // "Design a header" offers. Two on-ramps to the same thing that
            // hand back different documents is a difference nobody can
            // explain — and an EMPTY header renders nothing at all, so a
            // site that published one would wonder why nothing changed.
            'blocks_data' => $role === 'generic' ? [] : ChromeStarter::document($role),
        ], auth()->id() !== null ? (string) auth()->id() : null);

        $this->redirect(url('/pages-builder/edit/'.$entry->getKey()));
    }

    /**
     * Turn a piece of chrome's sticky behaviour on or off.
     *
     * Here rather than in the builder because it is a property of the PART,
     * not of anything inside it — there is no node in the document to
     * select and no panel that would obviously own it.
     */
    public function toggleSticky(string $id, string $which = 'sticky'): void
    {
        $key = $which === 'stickyMobile' ? 'stickyMobile' : 'sticky';

        /** @var Entry|null $entry */
        $entry = Entry::type('pages_template')->find($id);
        if ($entry === null || ! in_array($entry->getAttribute('role'), ['header', 'footer'], true)) {
            return;
        }

        $behaviour = $entry->getAttribute('behaviour');
        $behaviour = is_array($behaviour) ? $behaviour : [];

        // Mobile follows desktop until somebody says otherwise, so the
        // first mobile toggle starts from what desktop is doing rather
        // than from false.
        $current = $key === 'stickyMobile'
            ? ($behaviour['stickyMobile'] ?? ($behaviour['sticky'] ?? false))
            : ($behaviour['sticky'] ?? false);

        $behaviour[$key] = $current !== true;

        $entry->setAttribute('behaviour', $behaviour);
        $entry->save();

        // Chrome is on every page, so its behaviour is too.
        app(PageCache::class)->flush();

        $where = $key === 'stickyMobile' ? 'On phones' : 'On wide screens';

        Notification::make()
            ->title($where.($behaviour[$key] ? ': sticks to the top now' : ': scrolls with the page now'))
            ->success()
            ->send();
    }

    /**
     * Create a popup document (renders site-wide as a dismissible overlay
     * once published; its Show-when conditions decide who sees it).
     */
    public function createPopup(EntryManager $entries): void
    {
        $title = trim($this->newPopupTitle);
        if ($title === '') {
            Notification::make()->title('Give the popup a title first.')->warning()->send();

            return;
        }

        $entry = $entries->create('pages_template', [
            'title' => $title,
            'kind' => 'popup',
            'blocks_data' => [],
        ], auth()->id() !== null ? (string) auth()->id() : null);

        $this->redirect(url('/pages-builder/edit/'.$entry->getKey()));
    }

    /**
     * Which page-settings groups a page overrides, as badge labels.
     *
     * A page's own settings (its background, its chrome choices) used to be
     * invisible everywhere except the builder's settings tab — a stale
     * override from an old experiment could repaint a page and nothing in
     * this list, the entry form, or an export would say why. The Lekha FAQ
     * page carried exactly that, and it was found by querying the database.
     *
     * Reads the attribute the row query already loaded — no extra query.
     *
     * @return list<string>
     */
    private function pageSettingsGroups(Entry $page): array
    {
        $settings = $page->getAttribute('page_settings');
        if (! is_array($settings) || $settings === []) {
            return [];
        }

        $groups = [];

        $style = $settings['style'] ?? null;
        if (is_array($style) && $style !== []) {
            // The stored shape (PageSettings::sanitize): scalars are base
            // values, `['$responsive' => [device => value]]` is per-device.
            $devices = ['base' => false, 'tablet' => false, 'mobile' => false];
            foreach ($style as $value) {
                if (is_array($value) && is_array($value['$responsive'] ?? null)) {
                    foreach (array_keys($devices) as $device) {
                        if (array_key_exists($device, $value['$responsive'])) {
                            $devices[$device] = true;
                        }
                    }
                } else {
                    $devices['base'] = true;
                }
            }

            foreach ($devices as $device => $present) {
                if ($present) {
                    $groups[] = $device === 'base' ? 'style' : 'style:'.$device;
                }
            }
        }

        foreach (['header', 'footer'] as $role) {
            if (is_string($settings[$role] ?? null) && $settings[$role] !== '') {
                $groups[] = $role;
            }
        }

        return $groups;
    }

    /**
     * Rows for the view.
     *
     * @return list<array<string, mixed>>
     */
    protected function getViewData(): array
    {
        /*
         * BOUNDED, and searchable.
         *
         * This used to fetch every page on the site and render all of
         * them. On a site with a few hundred pages that is a slow query,
         * a huge document, and — because the templates section sits below
         * this table — a header nobody can scroll to. The list is a
         * shortcut to recent work, not the canonical index; the full one
         * is the entry resource, linked from the view.
         */
        $query = Entry::type('page');

        $search = trim($this->pageSearch);
        if ($search !== '') {
            $query->where('title', 'like', '%'.$search.'%');
        }

        $total = (clone $query)->count();

        $pages = $query->orderByDesc('updated_at')->limit(self::PAGE_LIMIT)->get();

        $approvals = app(ApprovalManager::class);
        $tree = $search === '' ? $this->treeRows() : null;

        return [
            'pageTotal' => $total,
            'pageLimit' => self::PAGE_LIMIT,
            'pages' => $pages->map(fn (Entry $page): array => $this->pageRow($page, $approvals))->all(),
            'tree' => $tree === null ? null : array_map(
                fn (array $row): array => [...$this->pageRow($row['page'], $approvals), 'depth' => $row['depth']],
                $tree,
            ),
            'moveOptions' => $tree !== null && $this->movingPageId !== null ? $this->moveOptions($tree, $this->movingPageId) : [],
            'createFieldsUrl' => EntryResource::getUrl('create', ['type' => 'page']),
            // The canonical index, for when the shortcut list is not enough.
            'allPagesUrl' => EntryResource::getUrl('index', ['type' => 'page']),
            'templates' => Entry::type('pages_template')
                ->orderByDesc('updated_at')
                ->get()
                ->map(fn (Entry $template): array => [
                    'id' => (string) $template->getKey(),
                    'title' => (string) ($template->getAttribute('title') ?? 'Untitled'),
                    'slug' => (string) ($template->getAttribute('slug') ?? ''),
                    'kind' => (string) ($template->getAttribute('kind') ?? 'part'),
                    'role' => (string) ($template->getAttribute('role') ?? 'generic'),
                    'sticky' => is_array($behaviour = $template->getAttribute('behaviour'))
                        && ($behaviour['sticky'] ?? false) === true,
                    'stickyMobile' => is_array($behaviour)
                        && ($behaviour['stickyMobile'] ?? ($behaviour['sticky'] ?? false)) === true,
                    'status' => $template->status->value,
                    'builderUrl' => url('/pages-builder/edit/'.$template->getKey()),
                ])->all(),
        ];
    }

    /**
     * One page as the view shows it, in the tree and the flat list alike.
     *
     * @return array<string, mixed>
     */
    private function pageRow(Entry $page, ApprovalManager $approvals): array
    {
        return [
            'id' => (string) $page->getKey(),
            'title' => (string) ($page->getAttribute('title') ?? 'Untitled'),
            'path' => $page->path ?? $page->getAttribute('slug'),
            'status' => $page->status->value,
            'updated' => $page->updated_at?->diffForHumans() ?? '',
            'pendingApproval' => $approvals->pendingFor((string) $page->getKey()) !== null,
            'settingsGroups' => $this->pageSettingsGroups($page),
            'builderUrl' => url('/pages-builder/edit/'.$page->getKey()),
            'editUrl' => EntryResource::getUrl('edit', ['record' => $page->getKey(), 'type' => 'page']),
            'viewUrl' => $page->status->value === 'published' && $page->path !== null
                ? url('/'.$page->path)
                : null,
        ];
    }

    /**
     * The fallback locale's pages as a flattened tree, or null when there
     * are more than the tree shows. One locale only: a localized site keeps
     * one slug per locale, and every page twice would read as duplicates.
     *
     * @return list<array{page: Entry, depth: int}>|null
     */
    private function treeRows(): ?array
    {
        $fallback = LocalizationSettings::get()->fallback_locale;

        $query = Entry::type('page')
            ->whereNull('draft_of')
            ->where(fn ($q) => $q->where('locale', $fallback)->orWhere('locale', '')->orWhereNull('locale'));

        if ((clone $query)->count() > self::TREE_LIMIT) {
            return null;
        }

        return PageTree::flatten($query->get());
    }

    /**
     * Where the page being moved may go: every page outside its own
     * subtree, indented as the tree shows them.
     *
     * @param  list<array{page: Entry, depth: int}>  $tree
     * @return array<string, string>
     */
    private function moveOptions(array $tree, string $movingId): array
    {
        $excluded = array_flip(PageTree::subtreeIds($tree, $movingId));

        $options = [];
        foreach ($tree as $row) {
            $id = (string) $row['page']->getKey();
            if (! isset($excluded[$id])) {
                $options[$id] = str_repeat('— ', $row['depth']).PageTree::title($row['page']).' (/'.$row['page']->path.')';
            }
        }

        return $options;
    }
}
