# Templates and parts

> **Alpha.** Magna Pages is in alpha. How templates are stored and chosen can change between
> releases. Back up before updating.

Headers, footers, reusable sections, popups and collection templates are all entries of one
content type, `pages_template` (shown as **Template**). That means they get what pages get: drafts,
revisions, translations, the builder, and publishing. Only a **published** template renders on
the site; a draft or missing one is skipped.

Each template has a **Kind** and, for parts, a **Used as** role:

| Field | Values |
|---|---|
| **Kind** | `part`, `page`, `collection`, `popup`, `system` |
| **Used as** | `generic`, `header`, `footer` |
| **Handle** | The template's slug, generated from its title. Parts are addressed by it. |

This page covers the kinds Magna Pages renders: parts (headers, footers and generic parts), popups
and collection templates.

## Creating parts and popups

On **Site** → **Pages**, the **Headers, footers & parts** section has two short forms:

- **New template part**: a title and **Used as**: **A part referenced by a page**, **The site
  header** or **The site footer**. **Create part & open builder** creates it as a draft and opens it.
  A new header or footer starts from a simple ready-made layout (a header has a logo and a menu)
  instead of an empty document.
- **New popup**: a title. **Create popup & open builder** creates an empty draft popup.

Below the forms, every template is listed with its handle, kind, role and status, and an **Open
builder** button.

The **Used as** role is chosen at creation because a part without a role does not appear in the
header and footer pickers.

## Headers and footers

### Which header a page shows

For each page, the header (and, the same way, the footer) is chosen in this order:

1. **The page's own choice**, set in the builder's **Page** tab under **Header & footer**. Choosing
   **None — this page has no header** means no header at all, and stops here.
2. **The site default**, set under **Site settings** → **Site chrome** → **Default header**.
3. **A published part whose handle is literally `header`** (or `footer`).

At steps 1 and 2 the part must be published, of kind `part`, and marked **Used as** that role. If
it is not (for example it was unpublished, or repurposed as a footer), the next step is used
instead of rendering something unexpected. If nothing matches, the theme's own header is used.

On a localized site, the page gets the chosen part's translation in its own locale when one is
published, and otherwise the fallback-locale version.

### Sticky headers

For header and footer parts, the list on the **Pages** screen offers two independent toggles:

- **Sticky** / **Not sticky**: whether it sticks to the top on wide screens.
- **Sticky on phones** / **Not sticky on phones**: the same on phones.

They are separate because a header that follows you down a wide page can take up a large part of
a phone screen. Toggling flushes the page cache.

### Designing a header from the builder

If your theme draws its own header and no part exists, the builder can create one for you from the
header you are looking at. It starts from a ready-made layout, is created as a draft with a handle
such as `site-header` (never plain `header`), and changes nothing for visitors until you publish
it and choose it. This needs `pages.layout`.

Headers and footers can also be installed from the cloud library. They arrive unpublished, so
installing one never changes the live site until you choose it. This needs `pages.design`.

## Generic parts

A generic part is a reusable set of sections. A page includes one through a `ref` section that
names the part's handle; at render time the part's sections are placed where the reference is.
References inside a referenced part are not expanded (one level only), and a reference to a
missing or unpublished part renders nothing.

## Popups

Every published popup is rendered on the public site as a dismissible overlay. A popup that has
been dismissed stays dismissed for that visitor. The display conditions on its sections (audience,
time window, plugin conditions) apply as usual.

Targeting and timing are read from the `popup` object in the settings of the popup's first
section:

| Key | Meaning |
|---|---|
| `paths` | Shell-style patterns such as `/pricing` or `/blog/*`. When set, the popup shows only on matching paths. |
| `exclude` | Patterns removed from wherever the popup would otherwise show. |
| `frequency` | `once` (default), `session` or `always` |
| `delay` | Seconds before it appears, 0 to 300 |
| `scroll` | Percentage of the page scrolled before it appears, 0 to 100 |

The builder does not currently offer fields for these keys; they are set in the popup's document,
for example through a site kit. Path rules are decided on the server, so a popup limited to some
pages does not affect the cache of the others. Frequency, delay and scroll are decided in the
visitor's browser.

## Collection templates

When a content type is mounted under **Site settings** → **Collections on the site**, its single
entries render through a built-in view that shows the title, date and only the fields the type
marks as public. To design that page yourself, publish a template with:

- **Kind**: `collection`
- **Handle**: `{type}-single`, with underscores in the type handle replaced by hyphens. For a
  type `mount_article`, the handle is `mount-article-single`.

Design it in the builder like any page. Bindings in it resolve against the entry being shown, and
only the fields the type allows on the public site can be read. The archive (the prefix itself)
uses a built-in list view, 24 entries per page.

Collection templates are not offered on the **Pages** screen's forms; create one through core's
entry screens for the **Template** type, or bring one in with a site kit.

## Templates in site kits

Site kits carry templates under `templates`, keyed by handle and locale. A template's **Used as**
role and its sticky settings are not part of the kit format, so a header delivered by a kit is
picked up through the `header` / `footer` handle fallback. See [Site kits](/docs/pages-site-kits).
