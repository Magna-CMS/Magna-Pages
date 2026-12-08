# Magna Pages overview

> **Alpha.** Magna Pages is in alpha. It is incomplete and has known and unknown bugs. Data
> formats, block schemas and internal APIs can change between releases in ways that affect
> existing pages, and there is no supported upgrade path between alpha releases. Back up your
> database before every update, try it on a staging or scratch site first, and do not rely on it
> for a client site yet. Current published version: see the plugin catalog in your admin panel.

Magna Pages turns a headless Magna install into a rendered website. Magna core stores and serves
content through its API; Magna Pages adds the public pages a visitor sees, the headers and footers
around them, navigation menus, and a visual builder for putting them together.

Everything lives in your own database and renders through your own theme's Blade views. There is
no external editor service and no separate account.

## What it adds

- **Pages.** A `page` content type with title, slug, SEO title, meta description, a block
  document and page-level settings. Pages are hierarchical, draftable, localizable and keep
  revisions, because they are ordinary Magna entries.
- **A visual builder.** The builder canvas is the real rendered page, drawn by the same views a
  visitor gets. You click a heading on the canvas and edit it in place, drag blocks between
  columns, and set styles per device. See [The visual builder](/docs/pages-builder).
- **Blocks.** Magna core's standard block library, plus four blocks from this plugin: Loop,
  Embed, Navigation and Language switcher. Other plugins can add their own. See
  [Blocks](/docs/pages-blocks).
- **Headers, footers, parts and popups.** Template parts designed in the same builder: one
  header for the whole site, a different one for a single page, or none. See
  [Templates and parts](/docs/pages-templates).
- **Menus.** A menu builder with nested items, a Navigation block that renders any menu, and a
  public JSON endpoint for headless frontends. See [Menus](/docs/pages-menus).
- **Site settings.** Home page, 404 page, default header and footer, colour scheme, content types
  mounted at a URL prefix, consent-gated third-party scripts, maintenance mode, and the switch
  that hands the domain root to the site. See [Configuration](/docs/pages-configuration).
- **Review and publishing.** Edit locks so two editors cannot overwrite each other, a review queue
  for editors who may not publish, revisions you can preview and restore, and comments pinned to
  blocks. See [Everyday use](/docs/pages-usage).
- **Checks.** Accessibility findings and a performance summary for the page you are editing,
  inside the builder.
- **Automatic redirects.** Renaming a published page's slug records a `301` from the old address.
- **Page cache.** Successful guest responses are cached in the database and purged when the content
  behind them changes.
- **Site kits.** Export the whole site as one JSON file, compare it with another environment, and
  apply it there. Themes use the same format to ship demo content. See
  [Site kits](/docs/pages-site-kits) and [Command reference](/docs/pages-cli).

## Requirements

- Magna core 1.x and PHP 8.3 or newer (from the plugin's `magna.json` `compat` constraint).
- A theme, for a designed site. Without an active theme, pages render in a built-in shell.

Some theme integrations (importing a theme's demo content, carrying content on a theme update) are
offered by Magna core's **Themes** page and only appear on a core recent enough to provide them.
When the option is missing, update core first.

## Documentation

| Page | Covers |
|---|---|
| [Installation](/docs/pages-installation) | Installing from the panel, permissions, uninstalling |
| [Configuration](/docs/pages-configuration) | Every field on the **Site settings** screen |
| [Everyday use](/docs/pages-usage) | Creating and publishing pages, review queue, experiments, scheduled design |
| [The visual builder](/docs/pages-builder) | The builder's panels, canvas, locks, history and checks |
| [Blocks](/docs/pages-blocks) | Every block available, and how plugins add more |
| [Templates and parts](/docs/pages-templates) | Headers, footers, generic parts, popups and collection templates |
| [Menus](/docs/pages-menus) | The **Menus** screen, the Navigation block and the menus API |
| [Site kits](/docs/pages-site-kits) | The site-kit format, environment promotion and theme demo content |
| [Command reference](/docs/pages-cli) | Every Artisan command the plugin adds |
