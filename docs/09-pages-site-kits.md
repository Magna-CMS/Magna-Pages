# Site kits

> **Alpha.** Magna Pages is in alpha. The site-kit format is versioned, but what it carries can
> still change between releases. Keep a database backup before applying a kit to a site with real
> content.

A **site kit** is one JSON file describing "the site" as Magna Pages sees it: pages, templates,
menus, patterns and a few site settings, plus records from other plugins that take part. Site kits
are used for three things:

- **Promoting between environments**: build a site on staging, export it, review the difference
  against production, then apply it there. See [Command reference](/docs/pages-cli).
- **Theme demo content**: a theme ships kits that Magna core's **Themes** page can import.
- **Theme updates**: when a theme's kits change, the update carries the changes onto your site
  without overwriting what you edited.

## What a kit contains

```json
{
    "format": "magna-site-kit",
    "version": 1,
    "pages": [],
    "templates": [],
    "menus": [],
    "patterns": [],
    "settings": {
        "home_page_slug": "home",
        "not_found_page_slug": null,
        "maintenance_mode": false,
        "collection_mounts": []
    }
}
```

| Key | Contents |
|---|---|
| `format`, `version` | Must be `magna-site-kit` and `1`. Anything else is refused. |
| `pages` | One row per page and locale: `status`, `title`, `slug`, `path`, `locale`, `translation_group`, `template`, `meta_title`, `meta_description`, `blocks_data`, `page_settings`, `parent` (only the keys that have a value) |
| `templates` | The same row shape for template parts, popups and collection templates, plus `kind` |
| `menus` | `handle`, `name` and the item `tree`, with page items referring to pages by slug |
| `patterns` | `name`, `kind` (`section` or `block`) and the pattern's `document` |
| `settings` | The home and 404 pages by slug, maintenance mode, and collection mounts |
| `vendor:entity` | Records from other plugins, such as `forms:forms`. Keys from plugins always contain a colon. |

Everything refers to other things by **slug, handle or name, never by database id**. Ids differ
between environments; slugs are the site's own names. A page row is identified by its slug and
locale together, so the same slug in two locales is one page and its translation.

### Nesting pages: `parent`

A page row nests under another page with `parent`, naming the parent by slug:

```json
{ "slug": "case-studies", "title": "Case studies" },
{ "slug": "acme", "title": "Acme", "parent": "case-studies" }
```

The child is served at `/case-studies/acme`. Where the same slug exists under different parents,
name the parent by its full path instead (`"parent": "work/overview"`). An export writes the
parent's path.

- Rows can be listed in any order: parents are applied before their children. A parent the kit
  does not contain is looked up among the site's existing pages.
- A localized row looks for its parent in its own locale first, then the fallback locale.
- No `parent` key leaves an existing page where it is; `"parent": null` moves it to the top level.
- A `parent` that names no page is ignored: a new page is created at the top level.

The same applies to sync, demo-content imports and theme updates.

### What a kit does not contain

- **Media files.** Blocks refer to media by id, and media is not bundled. Move media separately
  and check images after applying a kit to another environment.
- A template's **Used as** role and its sticky settings. A header or footer delivered by a kit is
  picked up through the `header` / `footer` handle fallback (see
  [Templates and parts](/docs/pages-templates#which-header-a-page-shows)).
- The **Site settings** fields other than those listed above: default header and footer, colour
  scheme and integrations.
- Design-token changes made in the builder's **Design** drawer, scheduled design changes,
  redirects, comments, revisions, experiment counters and the page cache.

## Applying a kit (sync)

`php artisan magna:site:sync <path>` applies a kit to the current site:

- **Pages and templates** are upserted by slug and locale. A row that exists is updated with the
  kit's values; one that does not is created. If the kit row says `published`, the entry is
  published.
- **Menus** are created by handle when missing, and the item tree of every menu in the kit is
  replaced by the kit's tree.
- **Patterns** are upserted by name. A pattern that fails validation is skipped; the rest of the
  kit still applies.
- **Plugin sections** are handed to the plugin that registered them.
- **Settings**: the home and 404 pages are set when the kit names a page that exists; maintenance
  mode changes only when the kit includes the key; collection mounts are replaced when the kit
  includes them.

The whole kit applies in one database transaction: it lands completely or not at all. Afterwards
the page cache is flushed.

Sync never deletes. Pages, templates and menus that exist on the site but not in the kit are left
alone; `magna:site:diff` lists them as `localOnly`.

When a kit creates a page in a non-fallback locale, it is linked as a translation of the
fallback-locale page with the same slug, so language links and the language switcher work. Rows
that already exist keep their existing translation links.

A kit can contain a section from a plugin that is not enabled on the receiving site. That section
is skipped and reported ("Skipped unknown kit section(s)"), and the rest applies.

## Comparing first (diff)

`php artisan magna:site:diff <path>` shows what a sync would change without changing anything. For
pages, templates and menus, and for each plugin section, it lists keys under:

| Bucket | Meaning |
|---|---|
| `added` | In the kit, not on the site: sync would create it |
| `changed` | On both and different: sync would overwrite the site's version. Menus present on both are always listed here, because their trees are always replaced. |
| `localOnly` | On the site, not in the kit: sync leaves it alone |

Page and template keys read `slug@locale` (the locale is empty for single-language rows). Patterns
and settings are not part of the diff output.

Review `changed` carefully on a site whose pages have been edited since the kit was made: sync
replaces each changed page's whole document.

## Theme demo content

A theme ships site kits in its `starter/` folder. By default every `starter/*.json` file is a demo
bundle. A theme can name its demo bundles explicitly in `theme.json`, which lets it keep optional
kits beside them that are not part of the demo:

```json
{
    "demoContent": ["starter/site.json"]
}
```

Only `.json` files inside the theme's own `starter/` folder are read, and each must be under
25 MB.

On a site with Magna Pages enabled, Magna core's **Themes** page (**System** → **Themes**) offers
demo content:

- **Include demo content**, ticked when installing a theme from the marketplace, imports it right
  after the install.
- **Import demo content** on an installed theme's card imports it on request.

Importing demo content **only adds what your site does not have**:

- pages and templates are created when their slug and locale are free, and skipped otherwise;
- a menu is filled only when it does not exist or has no items;
- patterns are added only under names not already taken;
- plugin records are added only when the plugin reports them as new;
- the home and 404 pages are set only when none is set; maintenance mode and collection mounts are
  never changed.

Nothing you made is changed. The notification reports what was added and how many items were
already on your site and left unchanged. The import is one transaction.

These options appear only on a Magna core version that provides them. If you do not see them,
update core first.

## Theme updates that carry content

When a theme update changes its kits, and your core version supports it, the update applies those
changes to your site by comparing three versions of every page, template, menu, pattern and plugin
record: what the old theme shipped, what your site has now, and what the new theme ships.

| Your site's copy | Result |
|---|---|
| Missing | Added |
| Already matches the new version | Nothing to do |
| Unchanged since the old theme shipped it | Updated to the new version |
| Edited by you | **Kept**, and listed for review |

Nothing is deleted, and maintenance mode is never touched. After the update, the theme's card on
the **Themes** page shows "Kept *N* you edited" with each entry. **Use theme version** replaces one
entry with the theme's version; **Use theme version for all** replaces them all. Pages and menus
replaced this way keep your version in their history, so it can be restored.

## For developers: kit sections from your plugin

A plugin whose records a page depends on (for example a form a form block selects by handle) can
travel with the kit by implementing `Magna\Contracts\RegistersSiteKitSections` and returning
`Magna\Contracts\SiteKitSection` objects. Each section exports its rows, reports a diff, and
applies rows inside the kit's transaction.

A section key must be namespaced `plugin:entity` (it must contain a colon), and two plugins cannot
register the same key. Both mistakes fail loudly the first time a kit is built or applied.
