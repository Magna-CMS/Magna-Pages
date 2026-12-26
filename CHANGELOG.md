# Changelog

All notable changes to Magna Pages are recorded here.

This project is in alpha. Until 1.0, breaking changes can land in any release, and
there is no supported upgrade path between alpha versions.

## [Unreleased]

## [0.9.6-alpha] - 2026-12-26

### Security

- **Experiment beacon counts are deduplicated per visitor.** A visitor could previously inflate
  an experiment's impression and conversion counts by replaying the public beacon. Each
  visitor is now counted once per experiment event, and the beacon throttle is tightened to
  30 requests a minute.

### Changed

- A `theme.json` whose `type` is not a recognised value now logs a warning.

### Fixed

- **The demo never activated Launch.** `magna:pages:demo` asked for `magna/launch`, but the theme's
  name is `magna-cms/launch`, so it reported "Launch theme not installed" even when it was. The
  `magna:theme-addon:make` example in the CLI docs used the old name too.

## [0.9.3-alpha] - 2026-12-09

A plugin page drawn in the site shell gets its plugin's own SEO head.

### Changed

- **Frontend pages ask Magna SEO who owns their path.** With SEO 1.3, the source that claims the
  path supplies the head. A blog post then gets its article metadata, author and featured image,
  and a blog listing gets its pagination links. The subject's stored SEO override applies in
  full: title, canonical, robots, Open Graph, Twitter and share images. Before, only the
  description applied. Pages still knows nothing about any plugin. A path no source claims, and
  any page on an older SEO, keeps the minimal head it had.

### Fixed

- **A/B tracking answered 419 for guests.** The tracking route exempted `ValidateCsrfToken`, but
  on Laravel 13 the web group registers its parent class, `PreventRequestForgery`. Exempting the
  subclass removed nothing. A guest's POST has no token, because the page that sends it can come
  from a shared cache, so every one was refused. The route now exempts `PreventRequestForgery`.

## [0.9.2-alpha] - 2026-12-07

The home page has one address per locale: the root.

### Fixed

- **The home page's hreflang links named its slug.** `LocaleAlternates` built
  every alternate from the page slug, so the home page's language cluster read
  `/home`, `/ml/home` while the page itself was served (and canonical) at `/`
  and `/ml`. Search engines drop a cluster that never names the URL being
  read. The home page's alternates (and the language switcher) now point at
  the locale roots. Other pages are unchanged.
- **`/home` was a second copy of the home page.** The slug addresses
  (`/home`, `/ml/home`) now answer `301` to their locale root, keeping any
  query string, so indexed slug URLs fold into the root.

Both apply only when the page router owns `/`. With a panel or another route
mounted there, the slug stays the home page's address and nothing changes.
`FrontPage` now holds that check (moved out of `PageRenderer`) and the
"is this the home page or one of its translations" test.

## [0.9.1-alpha] - 2026-11-20

Translated site kits. A kit can now carry the same site in several locales —
English slugs in every locale, so `/ml/features` is the `features` page in
Malayalam — and apply it so the translations behave as translations.

### Fixed

- **A kit's home page could bind to a translation.** `PageSlugs::idForSlug()`
  ran an unscoped, unordered lookup, so with a Malayalam `home` row present the
  site's home page could become the Malayalam one and bare `/` would serve it.
  It now names the fallback-locale page only. Must ship before any non-English
  kit rows reach a live site.
- **Kit translations were orphans.** `EntryManager::create()` roots every new
  entry in its own translation group and its validator strips a group a kit
  carries, so applied translations had no hreflang pair, no language switcher
  and a localized home that resolved to nothing. `SiteKit` now adopts the
  fallback-locale twin's group (same type, same slug) when it creates a
  translated row. Rows that already exist keep their linkage.
- **Chrome ignored the page's locale.** A page now gets the header or footer
  in its own locale when one is published (by slug, or the chosen/default
  part's translation), falling back to the fallback-locale part. The slug
  lookup is ordered; it used to take whichever duplicate the database returned.
- **A language switcher in the footer showed nothing.** Header and footer parts
  now receive the page's `localeAlternates`.

## [0.9.0-alpha] - 2026-11-19

### Added

- **A theme's demo content can be taken back out.** `ThemeKitRemover` answers core's
  `ThemeContentRemover` (Magna core 1.7.4): every page, header/footer part, menu, pattern
  and plugin row the site still has exactly as the theme ships it is removed, in one
  transaction; anything edited stays and is listed with the reason. A demo page the site's
  own content still needs stays too: linked from the owner's menu or page, a parent of the
  owner's page, or a collection mount. Links between the demo's own pages do not hold
  anything back, or one edited page would keep the whole demo. The home, not-found and
  default header/footer settings are cleared when they pointed at a removed page. Bound
  only on a core that defines the contract.

### Changed

- The site-kit row helpers the theme update used are now a shared trait (`ReadsKitRows`),
  so the update and the removal always agree which site row a kit row means.

## [0.8.2-alpha] - 2026-11-18

### Fixed

- **Magna SEO scored the wrong title.** The head prints a page's `meta_title` verbatim, but the SEO
  subject carried only the page's short name, so SEO's content analysis failed every page on
  "keyword in title" and "title length". The subject now carries `raw['meta_title']`; scoring it
  needs Magna SEO 1.2.3.

## [0.8.1-alpha] - Unreleased

### Changed

- `PageRenderer` hands its header and footer work to a new `ChromeRenderer`, which keeps the class
  under the 600-line ceiling core enforces on plugin source. Rendered output is unchanged.

## [0.8.0-alpha] - Unreleased

### Added

- **The head contract.** `DocumentHead` is a registry other plugins add `<head>` markup to; the
  renderer passes the merged result to the layout as `$headHtml`, with `$headProvides` naming the
  tags it already carries (title, description, alternates, icon, canonical) so a layout skips its
  own. A provider that throws is reported and skipped. Nothing is computed for the builder canvas,
  chrome edited in its slot, or a template part rendered bare. `magna:theme:check` allows
  `{!! $headHtml !!}` and `{!! $headHtml ?? '' !!}`, and the built-in fallback layout prints it.
- **Magna SEO integration**, when SEO is installed (no dependency either way). A `pages` SEO
  source puts published pages into `/sitemap.xml` (as `sitemap-pages.xml`), `/llms.txt` and the
  SEO scans: the home page at the site root, never the not-found page, nothing in maintenance
  mode, FAQ blocks collected as `FAQPage` data. The `seo` head provider prints SEO's meta,
  canonical, share cards and JSON-LD into every rendered page, with the page's own SEO title and
  description verbatim and the not-found page `noindex`. Plugin frontend pages and collections get
  a minimal subject (canonical, share card, site-wide tags).

### Changed

- Saving Magna SEO settings flushes the page cache, like general and theme settings already do.

### Compatibility

- A theme that ignores `$headHtml` renders exactly as before, so nothing is printed twice. A
  theme that prints it needs this release installed first: 0.7's auditor rejects the variable.

## [0.7.0-alpha] - Unreleased

### Added

- **Theme updates carry their content.** `ThemeKitUpdater` binds core's
  `Magna\Themes\ThemeContentUpdater` (Magna CMS 1.8.0+). On a theme update every page,
  template part, menu, pattern and plugin record is compared three ways: the outgoing
  theme's kit, the site, and the incoming kit. What the site never edited follows the theme,
  what it already matches is left alone, and what an editor changed is kept and reported, so
  the Themes page can offer **Use theme version**. `replace()` applies the theme's version on
  request, writing a restore point first for a draft page; a published page's save leaves its
  own revision. Maintenance mode is never touched; the home and not-found pages move only when
  the site still points where the outgoing theme left them.
- **Uploaded themes are audited.** `ThemePackageAudit` binds core's `Magna\Themes\ThemeAudit`
  with the same restricted-view rules as `magna:theme:check`, run on the unpacked zip before
  anything is installed. `ThemeAuditor::auditDirectory()` audits a directory that is not an
  installed theme yet.

### Fixed

- **`magna:site:diff` no longer calls every page "changed".** The comparison now sorts object
  keys at every depth (jsonb hands them back in its own order), applies the same rich-text
  sanitising to the kit side that a save applies, and compares only the fields the kit row
  sets. A site synced from a kit now diffs clean against it; lekha/billing's live site had
  reported 16 of 16 pages changed while matching the kit word for word.
- **A kit that does not mention maintenance mode leaves it alone.** `apply()` used to switch a
  site in maintenance back on to the public whenever the kit omitted the key.

## [0.6.0-alpha] - 2026-10-22

### Added

- **Theme demo content.** `SiteKit::applyMissing()` applies a site kit add-only: pages and
  templates whose slug the site already has are skipped, a menu is filled only when missing
  or empty, patterns only by new name, plugin sections receive only the rows their `diff()`
  reports as added, and the home / 404 pages are set only when unset. Maintenance mode and
  collection mounts are never touched. `ThemeKitImporter` binds it as core's
  `Magna\Themes\ThemeContentImporter` (Magna CMS 1.7.0+), which powers **Include demo
  content** and **Import demo content** on the Themes page. On older cores the binding is
  skipped.

## [0.5.0-alpha] - 2026-10-21

Requires Magna CMS 1.6.2 or newer — everything below builds on the frontend seams
that version introduced (`RenderContext`, `CacheCollector`, `LocaleUrls`,
`PaginatedDataSource`, `DeclaresCacheability`, `PublicContentChanged`,
`PublicUrlsMoved`, `magna::partials.pagination`).

### Added

- **The Loop block can paginate.** A new `pagination` field (`none`, the default, or
  `pages`) pages through any data source that implements `PaginatedDataSource`:
  the block fetches the page `?page=N` asks for, and renders core's
  `magna::partials.pagination` under the list. Page 1 is always the bare path. A
  source that cannot paginate keeps rendering its plain, clamped list. Loop views
  receive `$block['_resolved']['items']` as before and, new,
  `$block['_resolved']['pagination']` — a `Magna\Frontend\Pagination`, or null. Every
  paginated block on one page shares the same `?page=`.
- **Data sources travel with what they know about freshness.** A source that
  implements `DeclaresCacheability` tags the cached page with its `cacheTags()` and
  caps the cached copy's life at its `nextChangeAt()`. Sources now receive the
  request's `locale` beside `limit`.
- **Plugin frontend pages can be cached.** A data provider whose
  `FrontendPageResult` says `cacheable` has the response stored for guests, tagged
  with the result's `cacheTags` plus `frontend:{name}` and `site:pages`, and never
  past its `expiresAt`. Pages with an auth or permission requirement, and signed-in
  visitors, are never cached.
- **Plugin frontend pages are locale-aware.** `/fr/blog/hello` reaches the same
  plugin page as `/blog/hello`, with the locale recorded on `RenderContext` for the
  provider to read. A result's `localeAlternates` reach the layout, and the
  built-in layout prints them as `hreflang` links.
- **Other plugins can purge the cache and move URLs.** `PublicContentChanged`
  purges cached pages by tag, or flushes everything. `PublicUrlsMoved` records a
  redirect per move, with the same chain-collapse and loop-guard rules a page
  rename gets, and drops any copy still cached at the old address.
- **A page listing the latest pages stays current.** The built-in "Latest pages"
  source tags what it renders `pages:listing`, and every page publish, update,
  unpublish and delete purges it. Before, a new page stayed missing from cached
  listings for up to an hour.

### Fixed

- **Redirects now match under a locale prefix.** A translated page's rename is
  recorded under its locale with the prefix stripped, but the router looked
  redirects up by the raw request path with no locale, so no redirect outside the
  fallback locale ever fired. Lookup now tries the raw path, then the localized
  path in the request's locale, then locale-less, and the `Location` keeps the
  prefix.
- **Flash messages are never cached or hidden by the cache.** A form that redirects
  back with a "sent" message or validation errors flashes them for the next
  request; that request could be served a cached copy without them, or store a
  copy carrying them for every later guest. A session holding flash data now
  bypasses the cache entirely.

### Changed

- The page cache stores a response under its path plus, at most, `?page=2` to
  `?page=100`, and only when something on the page paginated; every other query
  string still bypasses. A page past the end of a listing, or past page 100,
  answers the themed 404 and is never stored. The collection archive follows the
  same rule and renders the shared pagination partial.
- `Routing\LocalePrefix` is deprecated and delegates to core's
  `Magna\Frontend\LocaleUrls`.

## [0.4.0-alpha] - 2026-10-20

Requires Magna CMS 1.6.0 or newer — the frontend-page data provider contract
(`FrontendPageDataProvider`, `FrontendPageResult`, `FrontendPageRegistry::resolve()`)
first ships there.

### Added

- **Plugin frontend pages can take parameters and fetch their own data.** A
  `FrontendPage` may now declare a path such as `blog/{slug}` and a `controller`
  naming a `FrontendPageDataProvider`. The router captures the parameters, runs
  the page's auth and permission checks first, then asks the provider for a
  `FrontendPageResult`: its `data` reaches the view, its `title` lands in
  `<title>`, and its `metaDescription` reaches the layout's `$metaDescription`.
  A provider that finds nothing answers `null`, and the request falls through to
  the redirect table and the themed 404 exactly as a dead path does. Exact
  paths still outrank parameterized ones, and a published page entry at the
  literal path still outranks both. Existing exact-path pages render as before.
- A parameterized page is never offered in the menu picker and never links from
  a menu: it has no single address.

## [0.3.0-alpha] - 2026-10-19

### Added

- **A theme layout can resolve any menu, not only the header's.** The renderer
  resolved one hardcoded handle into `headerMenu`, so a second menu was stored,
  synced, editable in the admin, and unreachable from `layout.blade.php`. A
  design shipping five header links beside a fifteen-link drawer had to clone
  the header's nav client-side, and the drawer silently carried five of the
  fifteen. The layout payload now carries a `menu` closure beside `pageUrl`:
  `@php($drawer = $menu('secondary'))`. `headerMenu` is untouched, so a layout
  that has never heard of it keeps working, and an unknown handle resolves to
  an empty list rather than erroring — a theme shipping a drawer must not 500
  every page on a site whose owner has not built that menu yet.

### Added

- **A row can now store the width its columns actually render at.** A
  column's `span` is twelfths, and twelfths cannot say 1.15 / 0.85 — a ratio
  a designer reaches for constantly. Until now the only way to render one was
  a theme class that switched the row to `display: grid` behind the
  document's back, which left the builder faithfully showing the only number
  the document could hold while the page showed something else: in one real
  design, 26 of 28 multi-column bands stored `6, 6` and rendered 1.15fr /
  0.85fr, and dragging the width fields edited a number that controlled
  nothing. `settings.row.columnTemplate` is where that ratio lives now — a
  list of `fr` tracks, one per column, written by the same width fields that
  used to show twelfths, so what the editor sets is what the page renders.

  Four decisions worth knowing, because each one had an alternative:

  - **Setting it derives `display: grid`**, the way a column's align setting
    already derives `display: flex`. It is not a tidiness: each column
    carries an inline `flex: N N 0%` that a grid template on the row would
    otherwise lose to, and under grid that inline value stops applying on its
    own — no `!important` anywhere. `span` therefore survives untouched as
    the fallback the row returns to the moment the template is removed, and
    the producers keep the two in step, so the twelfths never end up
    describing a different layout from the tracks.
  - **Fr numbers only.** `auto`, `min-content` and percentages are refused by
    the renderer. A track the width fields cannot show is the exact
    disagreement this key exists to end; a row that genuinely needs one is a
    theme's layout, through a section class, where the theme is the stated
    owner rather than something the builder pretends to edit.
  - **The narrow-width behaviour is a value in the document, not a default.**
    A grid row does not inherit the one-column collapse the shell gives a
    flex row (the inline `flex` that collapse overrides is already inert), so
    "Stack on mobile" writes `mobile: "1fr"` where the builder can show it.
    A hand-written template with no mobile value applies at every width,
    which is what the document says.
  - **A row that stores no template is untouched** — no grid, no class, no
    stylesheet, byte for byte the page it was.

  The key is classified as a STRUCTURE patch rather than a style one: it is
  the decision the span field makes, it has to agree with `span`, and one
  gesture must not need two capabilities. Changing a column width still needs
  `pages.layout`, exactly as it did.

  Two things stop applying while a template is set, by the nature of grid:
  the row's Direction and Wrapping controls.

## [0.2.1-alpha] — 2026-10-13

Requires Magna CMS 1.4.9 or newer for the block-behaviour mechanism below to
do anything. It is safe to ship against an older core, and deliberately so:
the renderer's include is `@includeIf`, so on a core with no
`block-behaviour/` views it resolves to nothing at all. Verified against core
1.4.8's views with this release's renderer — pages render, no view-not-found,
and a block that carries its behaviour inline keeps working exactly as it did.
The theme audit's new warnings are likewise correct on an older core: there,
`scheme-toggle`'s default view really does still ship inline `<script>` that
an override drops, which is the defect being warned about.

### Fixed

- **A page's own settings now travel with the site kit.** `page_settings` —
  the per-page background and chrome choices the builder's settings tab
  writes — was absent from the kit's entry keys, so an export silently
  dropped it, `magna:site:diff` could not see it drift between environments,
  and a sync left whatever the target already had. A stale override could
  therefore live in one environment's database and nowhere else, invisible
  to every tool. The semantics are deliberate: a kit row without the key
  (one exported before this release) leaves existing settings alone on
  apply, a present-and-empty value is an explicit clear and applies, and the
  diff treats cleared and never-set as equal so an old kit does not read as
  permanent drift.

- **Overriding a block view no longer drops the block's behaviour.** A block's
  behaviour now ships as a sibling view
  (`block-behaviour/{handle}.blade.php`) that the renderer includes beside
  whichever markup view the theme chain picked, resolved on the `magna::`
  namespace alone and never through `theme::`. Overriding
  `views/blocks/{handle}.blade.php` therefore replaces markup and nothing
  else. Before this, `scheme-toggle` carried its un-hide, click handler and
  stored choice in an `@once` script inside its own view, and `ThemeAuditor`
  refuses a theme's block view any `<script>` — so a theme that overrode the
  view purely to restyle the button lost the behaviour and was forbidden from
  putting it back. The symptom was not a styling regression anyone would spot
  while looking at the page: the markup renders `hidden`, so what shipped was
  a permanently invisible, dead control, with nothing reporting that an
  override had dropped anything.

### Added

- **The pages list says when a page overrides the theme.** A page whose
  `page_settings` is non-empty now carries a badge naming the groups it
  overrides (`style`, `style:tablet`, `style:mobile`, `header`, `footer`).
  Before this, a per-page style set in the builder was visible in exactly
  one place — the builder's own settings tab — so a stale background from an
  old experiment repainted the page and nothing in the admin said why; the
  one that prompted this was found by querying the database. The badge reads
  the attribute the list query already loads, so it costs no extra query.

- **The site kit now carries other plugins' entities.** The kit was a closed
  list of what this plugin owns — pages, templates, menus, patterns, settings
  — so a site whose pages reference another plugin's entity by handle applied
  cleanly and rendered a hole: the Lekha contact page shipped with a README'd
  "create the form by hand" step, which is the instruction a kit exists to
  make unnecessary. A plugin now registers a `SiteKitSection` (SDK 1.7's
  `RegistersSiteKitSections` contract, collected by core under
  `magna.site_kit.sections`) keyed `plugin:entity`, and export, diff, and
  sync carry it alongside the kit's own keys, inside the same all-or-nothing
  transaction. A section key no enabled plugin claims is skipped and
  reported, never fatal — an older installation reads a newer kit and says
  what it could not place. `magna:site:sync` also finally prints the pattern
  count it already recorded, and both sync and diff name any unknown keys.

- **The theme audit reports what an override drops.** Every other rule in
  `ThemeAuditor` reads one file and judges it alone, which is precisely why
  the failure above was invisible. The audit now also compares an overriding
  block view against the default view it replaces, and warns on two things:
  inline `<script>` in the default that the override drops and may not
  legally reproduce, and a `data-magna-*` hook missing from the override —
  the one remaining way a repaired block can end up bound to nothing.
  Warnings rather than errors, because dropping either may be deliberate;
  dropping it unknowingly is the bug.

## [0.2.0-alpha] — 2026-10-06

Authoring fixes, most of them found by building a real marketing site on the
alpha rather than by reading the code. Three were silent: they lost an
author's work without saying anything, which is the worst way for an editor to
fail.

Requires Magna CMS 1.4.7 or newer — the site-root toggle and the site-identity
fields both read core settings this release introduced.

### Fixed

- **Relative links survived sanitization.** A URL with no scheme was dropped by
  the scheme allowlist, so `<a href="/pricing">` was stored and rendered as
  `<a rel="noopener noreferrer">` — the words kept, the destination gone,
  nothing reported. Linking to another page of your own site is the most
  ordinary thing a CMS does and it failed silently every time. Images carried
  the same fault: one dragged from the library has a `/storage/...` src, and it
  rendered blank. `javascript:` is still refused — it has a scheme, and that
  scheme is not on the list.
- **Blur stopped rewriting text nobody edited.** The inline rich editor
  committed on every blur with no dirty check, so focusing a text block and
  clicking away rewrote its body as the editor's own round trip — dropping
  tables, definition lists, figures, `details` and every `h1`–`h6` the server
  sanitizer allows but the inline schema does not model.
- **A `json` field had no editor.** It fell through to the single-line text
  input and read as empty, so a `features` block whose items were a real array
  showed a blank box, and the first keystroke replaced the array with that
  string. It now gets a textarea, and an edit that does not parse is refused
  and shown rather than saved over the list.

### Added

- **Section CSS class and anchor** in the builder's Advanced tab. Both have
  always rendered and both were editable in the old editor, but pages are only
  edited here — so a theme whose vocabulary is "the class chooses the band" had
  no way to say which band a section is.
- **Patterns travel in the site kit.** A `patterns` key on the bundle, upserted
  by name, so a theme can ship a composite instead of asking an editor to
  rebuild it by hand. Validated through the same gate as a user's own "save as
  pattern"; one that fails is skipped rather than aborting the sync.
- **`blockSeeds` in `theme.json`** — what a freshly inserted block starts with,
  merged over the schema's seed per handle, so a theme states only the keys it
  wants to differ.
- **Site identity in Site settings** — the site's name and tagline, mirrored
  from core's own settings screen. Every page title carries the name, so a
  published site no longer introduces itself as "Magna CMS".
- **Site root toggle** — hand `/` to the site and move the admin panel to
  `/admin`. The mechanism is core's; this screen offers it, because freeing the
  root only means anything on a site with a frontend to put there.
- **Accessible names on containers** — an optional `role` and `label`, so a
  composite that reads as one picture announces as one thing rather than a pile
  of fragments. `figure` and `nav` join the tag options.
- **Table header columns and footers** — `th[scope=row]` and `tfoot`, so a
  table of figures says what each row is and distinguishes a total from one
  more row of data.

### Changed

- A settings change made anywhere now flushes the rendered page cache when it
  could affect what was rendered, rather than leaving the old value on the
  public site until the hour-long TTL expired.

## [0.1.0-alpha] — 2026-09-28

First public release. Published early so the architecture can be read and
discussed, not because it is finished.

### Added

- **Visual builder** — a Vue 3 + TypeScript editor whose canvas is the real
  rendered page, drawn by the production Blade views in an iframe, with nodes
  mapped back to document positions by server-stamped attributes.
- **Document model** — pages as a tree of sections, columns and blocks, written
  through JSON Patch operations that are classified by what they touch and
  authorised per capability before being applied.
- **Block library** — headings, text, images, galleries, buttons, icons, video,
  HTML, tables, code, quotes, callouts, file downloads, FAQs, heroes, features,
  pricing, stats, testimonials, team, logos, search, containers, spacers and
  dividers.
- **Templates and chrome** — reusable template parts; a page may choose a header
  and footer, inherit the site default, or switch either off.
- **Menus** — nested menu builder with a `nav` block that renders any defined menu.
- **Design tokens and responsive styles** — global colour, type and spacing
  tokens, per-node styles per breakpoint, with light and dark emitted into one
  stylesheet so pages stay cacheable.
- **Revisions, locks and review** — restorable revisions, document locking so two
  editors cannot silently overwrite each other, and publish requests for editors
  without publish rights.
- **Checks** — accessibility findings and performance notes computed for the page
  being edited.
- **Dynamic content** — a `loop` block over data sources that plugins register,
  plus dynamic tags and display conditions.
- **Patterns and library** — save a section as a reusable pattern; browse and
  install layout assets.
- **Extensibility** — plugins contribute blocks, data sources, dynamic tags and
  display conditions through SDK contracts; the inspector is driven entirely by a
  block's own field schema, so a third-party block gets a working editor with no
  builder change.
- **Performance** — page cache keyed by URL, a render budget bounding plugin data
  fetches, and automatic redirects when a page's slug changes.

### Known issues

- Repeater fields are new and lightly tested.
- An edit can be silently dropped if a setting is changed while the canvas is
  mid-reload.
- Block library depth is uneven; some blocks are placeholders.
- Theme integration is functional but under-documented.
- Editor test coverage is thinner than server coverage.

[0.1.0-alpha]: https://github.com/Magna-CMS/Magna-Pages/releases/tag/v0.1.0-alpha
