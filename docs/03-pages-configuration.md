# Configuring Magna Pages

> **Alpha.** Magna Pages is in alpha: settings and their behaviour can change between releases.
> Back up before updating.

All site-wide options are on one screen: **Site** → **Site settings**. You need the
`pages.settings` permission. The plugin's **Settings** button on the **Installed Plugins** tab
opens the same screen.

Click **Save settings** to apply. Saving flushes the page cache, because these settings affect every page.
Values are stored in Magna's settings table like any other settings group, so changes are cached
and audited by core.

## Site identity

| Field | What it does |
|---|---|
| **Site name** | Required. Appended to every page title, and what the logo block and the `site.name` binding render. |
| **Tagline** | Optional one-line description for themes and metadata. |

These two are core's general settings, shown here for convenience. Editing them here or on core's
settings screen changes the same values.

## Site structure

| Field | What it does |
|---|---|
| **Home page** | The page served at the site root. Lists published pages only. |
| **404 page** | Shown for unknown URLs. Leave empty for a plain 404 response. Lists published pages only. |

When the page router owns `/`, the home page's slug address (for example `/home`, or `/ml/home` on
a localized site) answers with a `301` to the root of its locale. When the admin panel or another
route answers `/`, the slug remains the home page's address.

## Site chrome

| Field | What it does |
|---|---|
| **Default header** | The header every page uses unless it chooses its own. Leave empty to use a published part whose handle is `header`. |
| **Default footer** | The same for footers, falling back to a published part whose handle is `footer`. |
| **Colour scheme** | **Follow the visitor's preference**, **Always light** or **Always dark**. |

Only template parts marked **Used as** header (or footer) are listed. Drafts are listed with
"(draft — publish to use)" and are not rendered until published. See
[Templates and parts](/docs/pages-templates).

The colour scheme is applied with CSS alone, so every visitor receives the same cached HTML.

## Collections on the site

Mount a content type at a URL prefix. The prefix serves the type's archive and `prefix/slug`
serves each entry. For example, type `article` with prefix `blog` serves `/blog` and
`/blog/{slug}`.

| Field | Rules |
|---|---|
| **Content type** | Only types whose schema declares `publiclyRenderable` are offered. The `page` type is not listed. |
| **URL prefix** | Lowercase letters, digits and hyphens; must start and end with a letter or digit. |

Mounts are re-checked every time they are read. A mount whose type no longer exists or is no
longer `publiclyRenderable` is ignored, so a stale setting cannot expose content. You can design
how a mounted type's single entries look with a collection template (see
[Templates and parts](/docs/pages-templates#collection-templates)).

## Integrations & consent

Register third-party scripts for the public site with **Register a script**.

| Field | Rules |
|---|---|
| **Handle** | Lowercase letters, digits and hyphens, starting with a letter or digit. |
| **Label** | Optional; defaults to the handle. |
| **Consent category** | **Necessary (always loads)**, **Analytics (consent)** or **Marketing (consent)**. |
| **Script URL** | Must start with `https://`. Any other URL is dropped when saved. |

Necessary scripts load on every page. Analytics and marketing scripts are rendered inert and run
only after the visitor accepts them in the consent banner (**Accept all** or **Only necessary**).
The visitor's choice is stored in their own browser, so cached pages stay identical for everyone.

## Site root

The **Serve the site at / and move the admin panel to /admin** toggle decides who answers at the
bare domain.

- **Off** (the default on a new install): the admin panel is at `/`. Your home page is reachable
  only at its own slug.
- **On**: the panel moves to `/admin` and `/` serves the home page.

Saving the change signs nobody out and changes no content. Bookmarks to the old panel address stop
working, and you are redirected to the panel's new address. This is a core setting offered here
because freeing `/` only matters once a site can serve it.

If you lose access to the panel, move it back from a shell:

```bash
php artisan magna:panel:path --root
```

## Availability

| Field | What it does |
|---|---|
| **Maintenance mode** | Serves the maintenance holding page, with HTTP status `503`, to visitors who are not signed in. Signed-in users still see the site, and the admin panel stays reachable. |

## Settings that live elsewhere

- **Design tokens** (site colours, type and spacing) are edited in the builder's **Design**
  drawer. See [The visual builder](/docs/pages-builder#design).
- **Menus** have their own screen. See [Menus](/docs/pages-menus).
- **Theme selection** is core's **Themes** page.
- **Where the site lives** (frontend URL and similar) stays in core's URL settings; this plugin
  does not duplicate it.

## Page cache

There is nothing to configure. Successful responses to visitors who are not signed in are cached
for up to an hour. Editing a page purges that page; saving a menu, site settings, core's general
settings, the active theme or SEO settings flushes the whole site. The plugin schedules
`magna:pages:cache-prune` hourly to delete expired rows; this needs the host cron entry
`* * * * * php artisan schedule:run`.
