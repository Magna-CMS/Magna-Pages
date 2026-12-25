<h1 align="center">Magna Pages</h1>

<p align="center"><a href="https://magna.jrstudios.dev">Website</a> · <a href="https://magna.jrstudios.dev/docs">Documentation</a></p>

<p align="center">
  <strong>A visual page builder plugin for <a href="https://github.com/Magna-CMS/Magna">Magna CMS</a>.</strong><br>
  Drag-and-drop pages, templates, menus and global styles — built on Laravel 13 and Filament 5.
</p>

<p align="center">
  <a href="LICENSE.md"><img alt="License: source-available" src="https://img.shields.io/badge/license-source--available-orange.svg"></a>
  <img alt="Status: alpha" src="https://img.shields.io/badge/status-alpha-red.svg">
  <a href="composer.json"><img alt="PHP ^8.3" src="https://img.shields.io/badge/php-%5E8.3-777bb4.svg"></a>
  <img alt="Laravel 13" src="https://img.shields.io/badge/laravel-13-ff2d20.svg">
  <a href="https://github.com/Magna-CMS/Magna"><img alt="Magna CMS" src="https://img.shields.io/badge/Magna%20CMS-%3E%3D1.6.2-6366f1.svg"></a>
</p>

---

<p align="center">
  <img alt="The Magna Pages builder: the element library on the left, the real rendered page in the canvas" src=".github/screenshots/builder-canvas.png">
</p>

Magna Pages is a plugin for [Magna CMS](https://github.com/Magna-CMS/Magna) that turns a headless
Magna install into a rendered website. It adds pages, reusable templates, headers and footers,
navigation menus, a design-token system, and a visual builder for putting it all together — the
drag-and-drop editing experience people expect from Webflow or Elementor, running inside a Laravel
application you own.

It is a Magna CMS plugin, distributed as a Composer package. There is no SaaS, no external editor
service, and no account to sign up for. Your content lives in your database and renders through your
Blade views.

## ⚠️ This is alpha software

Read this part before you install anything.

Magna Pages is published at **0.6.0-alpha**. It is incomplete and it has bugs — some of them known,
most of them not yet found. Data formats, block schemas and internal APIs will change in ways that
break existing pages. There is no upgrade path between alpha releases.

Use it on a scratch install. Don't put it on a client site yet.

It is published this early because the architecture is worth looking at and discussing, and because
real feedback finds problems faster than another six months in private. Issue reports are welcome.
Polish is not promised.

## What it does

**Visual editing on the real page.** The builder canvas is not a preview or an approximation — it is
your actual rendered page, in an iframe, drawn by the same Blade views a visitor gets. Click a
heading in the canvas and edit it in place.

**Structure.** Pages are a tree of sections, columns and blocks. Drop a row, split it, drag elements
between columns, nest containers.

**Templates and chrome.** Headers and footers are template parts a page can choose, override, or
switch off. Design one header and every page picks it up.

**Menus.** A menu builder with nested items, and a `nav` block that renders any menu you've defined.

**Design tokens and responsive styles.** Global colours, type and spacing as tokens; per-node styles
that can differ per breakpoint. Light and dark are emitted in one stylesheet, so every visitor is
served identical bytes and the page stays cacheable.

**Revisions, locks and review.** Every change is a revision you can preview and restore. Two editors
cannot silently overwrite each other. Editors without publish rights can request publication instead.

**Checks built in.** Accessibility findings and performance notes are computed for the page you are
editing, in the builder, rather than discovered after launch.

**Dynamic content.** A `loop` block iterates data sources that plugins register, so an installed
plugin's content lands on a visually built page without the builder knowing anything about it.

<p align="center">
  <img alt="A section selected in the builder, with its style inspector open" src=".github/screenshots/builder-inspector.png">
</p>

<p align="center">
  <em>Select anything in the canvas and its settings open beside it — spacing, background, type,
  borders, per breakpoint.</em>
</p>

## How the canvas works

Most builders maintain two renderers: one that draws the editor preview and one that renders the
published page. They drift, and the drift is where "it looked right in the editor" bugs come from.

Magna Pages has one. The canvas loads the real page through the real route, with the production
renderer, and the server stamps `data-magna-node` attributes onto each node so the editor can map a
click back to a document position. Editing is a JSON Patch sent to the server, classified by what it
touches — content, structure, style, binding — and authorised per capability before it is applied. An
editor with content rights can retype a heading but cannot delete the section it sits in.

The practical consequence: what you see while editing is what ships, because it is the same code
path. The trade-off is that the canvas is a full page render, so it is heavier than a virtual DOM
preview.

<p align="center">
  <img alt="The same page as a visitor receives it, outside the builder" src=".github/screenshots/rendered-page.png">
</p>

<p align="center">
  <em>The same page, published. Not a second renderer agreeing with the first — the same one.</em>
</p>

Both pictures above are captured from a running install by
[`e2e/screenshots.spec.ts`](resources/app/e2e/screenshots.spec.ts), so they are the builder as it
actually is rather than a mockup, and refreshing them after a UI change is one command.

## Themes

A theme supplies the Blade views, design tokens and CSS the canvas draws with — so the builder's
output looks like your site rather than like a builder. `theme.json` can also shape the editing
experience itself:

```json
{
    "blockSeeds": {
        "heading": { "level": "h2", "text": "Section title" }
    }
}
```

`blockSeeds` decides what a freshly inserted block starts with, merged over the schema's own seed,
so dropping a `features` block into your layout seeds content that belongs to your design instead
of three generic cards. Composites — a device mockup, a pricing table with its band — ship as
**patterns** in a site kit, which `magna:site:sync` upserts by name.

Writing one? Core block views put their classes on a **wrapper**, not on the semantic element:
`.magna-heading h2`, never `h2.magna-heading`. The second matches nothing and nothing warns you.

### The head contract (0.8.0)

Other plugins add to a rendered page's `<head>` through `Magna\Pages\Render\DocumentHead`, and
the layout receives the result as two variables:

| Variable | What it is |
|---|---|
| `$headHtml` | Trusted, escaped markup. Print it raw right after the viewport tag. |
| `$headProvides` | `title`, `description`, `alternates`, `icon`, `canonical` => bool: which tags `$headHtml` already carries. |

Keep your own title, description, hreflang links and icon, and skip each one the head already
provides. Guard both variables so the layout still renders on Pages 0.7:

```blade
<meta name="viewport" content="width=device-width, initial-scale=1.0">
{!! $headHtml ?? '' !!}
@unless($headProvides['title'] ?? false)
    <title>{{ $seoTitle !== '' ? $seoTitle : $title }}</title>
@endunless
```

`magna:theme:check` accepts `{!! $headHtml !!}` and `{!! $headHtml ?? '' !!}` from 0.8.0 on; an
older Pages rejects both, so a theme that prints it needs Pages 0.8.0-alpha or later installed
first. With no provider both variables are empty and a page renders exactly as before.

**Magna SEO** is the provider that matters. With SEO installed, every page gets its meta, an
absolute canonical (the home page's is the site root), Open Graph and Twitter cards, and one
JSON-LD graph; FAQ blocks become `FAQPage` data. A page's own *SEO title* and *Meta description*
are printed verbatim, and an explicit per-page SEO override wins over both. The not-found page
is always `noindex`. Pages also become an SEO source, so `/sitemap.xml` lists
`sitemap-pages.xml` (published pages, home at `/`, never the not-found page) and `/llms.txt`
lists them. Neither plugin depends on the other.

A plugin of your own can provide too:

```php
app(DocumentHead::class)->provide('acme', fn (DocumentHeadContext $context): ?DocumentHeadFragment
    => new DocumentHeadFragment('<meta name="acme" content="1">'));
```

A provider that throws is reported and skipped; the page still renders. Providers never run for
the builder canvas, chrome being edited in its slot, or a template part rendered bare.

## Requirements

- PHP 8.3+
- A [Magna CMS](https://github.com/Magna-CMS/Magna) install, 1.6.2 or later and below 2.0
  (Laravel 13 and Filament 5 come with Magna)
- Magna CMS 1.7.0+ for the Themes page's **Include demo content** / **Import demo content**
  (on older cores that integration is skipped)
- Magna CMS 1.8.0+ for theme updates that carry their content: on an update, pages, parts and
  menus nobody edited follow the theme and edited ones are kept for review, and uploaded theme
  zips are audited before install (on older cores an update changes files only)

The 1.6.2 floor was introduced in 0.5.0-alpha: pagination, locale-aware plugin pages, cacheable
plugin pages and cross-plugin cache purges and redirects all build on the frontend seams that Magna
version introduced (`RenderContext`, `CacheCollector`, `LocaleUrls`, `PublicContentChanged`,
`PublicUrlsMoved`).

No Node.js required to run it. The builder is a Vue 3 + TypeScript application, but the compiled
bundle is committed — you only need Node if you want to rebuild the editor yourself.

## Installation

From the root of your Magna CMS install:

```bash
composer require magna-cms/pages
php artisan magna:plugin:enable magna-cms/pages
```

Enabling the plugin validates its manifest, runs its migrations and registers its permissions.

## Usage

Open the admin panel, go to **Pages**, create a page, and choose **Open builder**. Navigation menus
are managed under **Menus**, and site-wide options under **Site settings**.

The plugin also adds Artisan commands, including:

| Command | What it does |
|---|---|
| `php artisan magna:site:export <path>` | Export pages, templates, menus, patterns and site settings to a site-kit JSON file |
| `php artisan magna:site:diff <path>` | Compare a site-kit file against the current site |
| `php artisan magna:site:sync <path>` | Apply a site-kit file to the current site (upserts only) |
| `php artisan magna:theme:check [vendor/name]` | Audit one installed theme, or all of them (manifest, tokens, view rules) |
| `php artisan magna:block:check <path>` | Validate a `block.json` block definition |

## Blocks

Works with Magna's standard block library: headings, text, images, galleries, buttons, icons, video,
HTML, tables, code, quotes, callouts, file downloads, FAQs, heroes, features, pricing, stats,
testimonials, team, logos, search, containers, spacers and dividers — plus dynamic blocks for menus, entry listings
and plugin data sources.

Plugins add their own. A plugin implements `RegistersBlocks`, ships a block schema and a Blade view,
and its blocks appear in the Add panel with a working inspector — no change to the builder.

```php
public function blocks(): array
{
    return [
        BlockDefinition::fromArray([
            'handle' => 'testimonial-wall',
            'label' => 'Testimonial wall',
            'icon' => 'blocks:grid',
            'category' => 'marketing',
            'fields' => [
                ['handle' => 'heading', 'type' => 'text', 'label' => 'Heading'],
                ['handle' => 'limit', 'type' => 'number', 'label' => 'How many', 'default' => 6],
            ],
        ]),
    ];
}
```

The inspector is driven entirely by that schema, so a third-party block gets a real editing UI
without writing any Vue.

## Known gaps

Being honest about where it stands:

- Repeater fields are new and lightly tested.
- An edit can be silently dropped if you change a setting while the canvas is mid-reload.
- The block library has uneven depth — some blocks are thorough, others are placeholders.
- A `json` field is edited as JSON text. It no longer eats your array, but it is not yet a
  structured editor.
- Section classes are free text — a theme's vocabulary lives in its README, not in the picker.
- Test coverage is good on the server, thinner in the editor.

Three silent data-loss bugs were fixed in 0.2.0-alpha — relative links being stripped, blur
rewriting untouched rich text, and `json` fields being overwritten on first keystroke. If you built
anything on 0.1.0-alpha, check your internal links: they were saved without their `href`, and
upgrading cannot put back what was never stored.

## Tech

Laravel 13 · Filament 5 · Vue 3 · TypeScript · Pinia · Vite · Pest · PHPStan · Playwright

113 PHP source files, 23 Vue components, 22 Blade views as of 0.6.0-alpha.

## License

Source-available, **not** open source — please don't call it that, and read
[LICENSE.md](LICENSE.md) before using it.

The short version:

- ✅ Run it, modify it for your own site, and **make money with it** — client sites, agency work,
  commercial products built *with* Magna CMS are all fine.
- ❌ Don't copy the code into another product, fork it into a separate distribution, redistribute it,
  or sell it as a builder of its own.

You may earn from what you build. You may not build a product out of this.

Want to do something the license doesn't allow? Open an issue — a commercial license may be
available.

## Links

- [Magna CMS](https://github.com/Magna-CMS/Magna) — the core
- [Magna Plugin SDK](https://github.com/Magna-CMS/Magna-Plugin-SDK) — build your own plugins
- [Magna Blog](https://github.com/Magna-CMS/blog) · [Magna Docs](https://github.com/Magna-CMS/magna-docs) · [Magna SEO](https://github.com/Magna-CMS/magna-seo)
