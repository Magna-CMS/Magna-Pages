# Installing Magna Pages

> **Alpha.** Magna Pages is in alpha: expect changes between releases and back up your database
> before installing or updating.

## Install from the admin panel

You do not need a terminal.

1. In the admin panel, open **Plugins** (in the **System** group).
2. Switch to the **Add New Plugin** tab. It lists the official plugin catalog.
3. Find **Magna Pages** and click **Install**.

The install runs in the background and shows its progress on the page. When it finishes, the
plugin is enabled. If you later disable it, enable it again from the **Installed Plugins** tab
with **Enable**.

Enabling the plugin:

- registers two content types, `page` (**Page**) and `pages_template` (**Template**);
- creates its own tables (redirects, menus, page cache, edit locks, patterns, global styles,
  publish requests, comments, experiment counters and scheduled styles);
- registers its five permissions;
- adds a **Site** group to the admin navigation.

## What appears in the panel

| Screen | Navigation | Needs |
|---|---|---|
| **Pages** | Site → Pages | `pages.content` |
| **Review queue** | Site → Review queue | `pages.publish` |
| **Experiments** | Site → Experiments | `pages.publish` |
| **Scheduled design changes** | Site → Scheduled design | `pages.design` |
| **Menus** | Site → Menus | `pages.settings` |
| **Site settings** | Site → Site settings | `pages.settings` |

The builder itself opens at `/pages-builder/edit/{id}` from the **Pages** screen.

## The site root

A fresh Magna install serves the admin panel at `/`, so your home page is reachable only at its
own slug (for example `/home`) until you hand the root to the site. Do that under **Site
settings** → **Site root**. See [Configuration](/docs/pages-configuration#site-root).

## Permissions

Grant permissions to roles under **Access** → **Roles**: open a role and tick them in its
permissions list. A role marked **Super admin** bypasses every permission check.

| Permission | Grants |
|---|---|
| `pages.content` | The **Pages** screen; opening the builder; editing field data inside blocks (text, images, select values); comments; viewing and restoring revisions; requesting publication |
| `pages.layout` | Structural edits in the builder: adding, removing, moving and reordering sections, columns and blocks; saving and deleting patterns; creating a header or footer from the builder |
| `pages.design` | Style edits, dynamic bindings, display conditions and node locks; the page's own settings (background, header and footer choice); the **Design** drawer (site-wide design tokens); installing a header or footer from the library; **Scheduled design changes** |
| `pages.publish` | Publishing from the builder; the **Review queue** (approve and return requests); **Experiments** |
| `pages.settings` | **Site settings** and **Menus** |

The builder checks these on the server for every edit, not only in the interface. An editor with
`pages.content` alone can retype a heading but cannot delete the section it sits in. A batch of
edits is checked as a whole before any of it is applied, so one refused operation stops the whole
batch.

Some blocks need a permission of their own. Core's **HTML** block needs `blocks.raw_html` to be
inserted.

A typical split:

| Role | Permissions |
|---|---|
| Content editor | `pages.content` |
| Designer | `pages.content`, `pages.layout`, `pages.design` |
| Publisher | the above plus `pages.publish` |
| Site administrator | all five |

## Uninstall and purge

Both actions are on the **Installed Plugins** tab of the **Plugins** page.

- **Uninstall** removes the plugin's files. Its tables and content are kept, so reinstalling picks
  your pages, templates and menus up again.
- **Purge** removes the plugin's files and drops its tables and its two content types with all
  their entries: every page, template part, menu, redirect, pattern, comment and cached page.
  This cannot be undone.

Before purging, export the site with `php artisan magna:site:export` (see
[Command reference](/docs/pages-cli)) or take a database backup.
