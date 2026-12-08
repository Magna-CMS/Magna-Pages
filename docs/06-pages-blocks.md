# Blocks

> **Alpha.** Magna Pages is in alpha. Block schemas can change between releases, and the library
> has uneven depth: some blocks are thorough, others are basic. Back up before updating.

Blocks are the pieces you drop into a column in the builder. The **Add** panel lists every block
installed on the site, grouped by category. The inspector for each block is generated from that
block's schema, so every block, including one from a third-party plugin, gets a working editing
panel.

Blocks come from three places: Magna core's standard library, this plugin, and other installed
plugins.

## Core blocks

These ship with Magna core. The exact set depends on your core version.

| Block | Category | What it holds |
|---|---|---|
| **Heading** | content | Text, level, alignment |
| **Text** | content | Rich text |
| **Button** | content | Label, URL, style, size, target |
| **Icon** | content | An icon from Magna's icon set, size, optional link and label |
| **Quote** | content | Quote, attribution, source |
| **Callout** | content | Body, heading, tone |
| **Code** | content | Code, language, file name |
| **Table** | content | Rows as text with a separator, header/row-header/footer options, caption |
| **HTML** | content | Raw HTML. Inserting it needs the `blocks.raw_html` permission. |
| **Image** | media | Image from the media library, alt text, caption, display |
| **Gallery** | media | Images, columns, lightbox |
| **Video** | media | A YouTube or Vimeo URL, or an uploaded video file; poster image; muted autoplay |
| **File download** | media | A media file, label, description |
| **Container** | layout | Holds other blocks; HTML element (`div`, `section`, `article`, `aside`, `figure`, `nav`), how it is announced to assistive technology, accessible name |
| **Spacer** | layout | Vertical space |
| **Divider** | layout | Style, optional icon |
| **Light / dark switch** | layout | Lets visitors switch colour scheme |
| **Hero** | marketing | Headline, sub-headline, background image, two calls to action, layout |
| **Call to Action** | marketing | Headline, body, two buttons, layout |
| **Features** | marketing | A list of features, layout |
| **Pricing** | marketing | Pricing tiers |
| **Stats** | marketing | Figures, columns |
| **Testimonials** | marketing | Testimonials, layout |
| **Team** | marketing | Team members, columns |
| **Logo Bar** | marketing | Logos, style |
| **FAQ** | marketing | Question and answer items |
| **Logo** | site | Logo image, or text when there is no image; height, alt text, link, and whether it is the page's main heading |
| **Search** | site | Search form: action URL, placeholder, parameter name, label |
| **Entries** | dynamic | A list of entries of one content type, with limit, sort and display options |

Some list-style fields (features, pricing tiers, stats, testimonials, team members, logos) are
currently edited as JSON text in the inspector, not as a structured editor.

## Blocks added by Magna Pages

### Loop

Category: dynamic. Lists items from a **data source** that a plugin registers, so another plugin's
content lands on a visually built page without the builder knowing anything about that plugin.

| Field | Notes |
|---|---|
| **Heading** | Optional |
| **Data source** | Required. Lists every registered source. Magna Pages registers **Latest pages**. |
| **Items** | How many items; default 6 |
| **Pagination** | **None** or **Pages**. Pages is honoured only where the source supports it. Pages use the `?page=N` query parameter, shared by every paginated block on one page. |

### Embed

Category: media. Embeds a video from an allowlisted provider.

| Field | Notes |
|---|---|
| **Video URL** | Required. A YouTube (`youtube.com/watch?v=…` or `youtu.be/…`) or Vimeo (`vimeo.com/{id}`) address over `https://`. |
| **Caption** | Optional |

Only the video id is taken from the URL; the player address is built by the plugin. YouTube videos
are embedded from `youtube-nocookie.com`. Any other URL embeds nothing.

### Navigation

Category: site. Renders a menu from **Site** → **Menus**.

| Field | Notes |
|---|---|
| **Menu** | Required. Lists the site's menus. |

The block refers to the menu by its handle, so renaming the menu does not break it. See
[Menus](/docs/pages-menus).

### Language switcher

Category: site. No fields. Links to the current page's published translations, labelled by locale
code. With one translation or none it renders nothing. It also works in a header or footer part.

## Blocks from other plugins

Any plugin can add blocks. They appear in the **Add** panel with a working inspector, without any
change to the builder. For example, Magna Forms adds a block for placing a form.

## For developers: adding a block

A plugin implements the `Magna\Contracts\RegistersBlocks` contract and returns block definitions
from `blocks()`:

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

The same definition can live in a `block.json` file. Validate one before shipping it:

```bash
php artisan magna:block:check path/to/block.json
```

Definition keys the builder uses:

| Key | Effect |
|---|---|
| `handle`, `label`, `icon`, `category` | Identity and where the block appears in the **Add** panel. `icon` is a name from Magna's icon set. |
| `fields` | The inspector. A field's `group` decides which inspector tab it appears in (default **Content**). |
| `container` | `true` lets the block hold other blocks. |
| `requiresPermission` | A permission needed to insert the block, checked on the server. |
| `inlineFields` | Which fields can be edited in place on the canvas. |

A select field can take its options from a class (`optionsFrom`) instead of a fixed list; the
builder receives the resolved options.

Rendering: the block's Blade view is looked up in the active theme first (`blocks/{handle}`), then
in the shared `magna::blocks` namespace. Put your styling classes on a wrapper element, not on the
semantic element inside it: core block views use `.magna-heading h2`, never `h2.magna-heading`.

Themes can change what a freshly inserted block starts with through `blockSeeds` in `theme.json`,
merged over the schema's own defaults:

```json
{
    "blockSeeds": {
        "heading": { "level": "h2", "text": "Section title" }
    }
}
```

Related contracts for plugins:

| Contract | Adds |
|---|---|
| `Magna\Contracts\RegistersDataSources` | Data sources for the **Loop** block |
| `Magna\Contracts\RegistersDynamicTags` | Dynamic tags for bindings and inline `{tag:…}` tokens |
| `Magna\Contracts\RegistersDisplayConditions` | Extra conditions under a section's **Show when** |
| `Magna\Contracts\RegistersSiteKitSections` | Your plugin's records in site kits (see [Site kits](/docs/pages-site-kits)) |
