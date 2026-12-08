# Menus

> **Alpha.** Magna Pages is in alpha: the menu screen and the menus API can change between
> releases. Back up before updating.

Menus are managed on **Site** → **Menus** (needs `pages.settings`). A menu is shown on the site by
a **Navigation** block, or by a theme layout that asks for it.

## Creating a menu

Type a name under **New menu** and click **Create**. The menu's **handle** is generated from the
name (lowercase, with underscores), for example `Primary navigation` becomes
`primary_navigation`. Two menus cannot share a handle.

The screen shows which handle the menu answers to. The Navigation block and theme layouts refer to
the handle, so **Rename** changes the menu's name but never its handle, and nothing that renders
the menu breaks.

**Delete menu** removes it after a confirmation. Anything rendering it then shows nothing.

Switch between menus with the **Menu** selector at the top.

## Adding items

The **Add menu items** column has three panels:

| Panel | Adds |
|---|---|
| **Pages** | Published pages, newest first. Tick any number and click **Add to menu**. |
| **Plugin pages** | Public pages that installed plugins register and allow in menus. Pages whose address has a parameter (such as `blog/{slug}`) are not offered. |
| **Custom link** | A **URL** and **Link text**, then **Add to menu** |

The **Pages** and **Plugin pages** panels have a search box.

## Arranging items

Under **Menu structure**, drag a row to reorder it, or drag it right to nest it under the row
above. Every move is also available as a button on the row, so the menu can be arranged with the
keyboard alone:

| Button | Effect |
|---|---|
| **Up** / **Down** | Move one place |
| **Nest under above** | Make it a child of the row above |
| **Out one level** | Move it up one level |
| **To top** | Move it to the first position |
| **Remove** | Delete the item |

Items can nest up to five levels below the top level.

Changes are not stored until you click **Save menu**. Saving flushes the page cache so every page
shows the new menu.

## Item settings

Click a row to open it:

| Field | Notes |
|---|---|
| **Navigation label** | The link text. A plugin page with no label uses the page's own title. |
| **URL** | Custom links only. Page items always follow the page's current address. |
| **Open in a new tab** | Opens the link in a new tab |

Four optional fields are hidden by default. Turn them on under **Show fields**:

| Field | Output |
|---|---|
| **Title attribute** | The link's `title` attribute |
| **CSS classes** | Classes on the item |
| **Link relationship (rel)** | The link's `rel` attribute |
| **Description** | A description that themes can display |

## How items behave on the site

- A **page** item links to the page's current URL, so renaming or moving the page keeps the link
  correct. If the page is deleted or unpublished, the item disappears from the menu.
- A **plugin page** item disappears if the plugin is removed. If the plugin page requires
  signing in, the item is shown only to visitors allowed to open it.
- A **custom link** is used as entered.

## Showing a menu

- In the builder, add a **Navigation** block and choose the menu. See
  [Blocks](/docs/pages-blocks#navigation).
- A new header part created from the **Pages** screen already contains a Navigation block.
- A theme layout can render a menu by handle; check your theme's documentation for which handles
  it expects.

## Menus API

Headless frontends can read a menu as JSON. No API key is needed, because a menu is the same
public navigation the rendered site shows every visitor.

```http
GET /api/v1/pages/menus/{handle}
```

`{handle}` may contain lowercase letters, digits, `_` and `-`.

Response:

```json
{
    "handle": "primary_navigation",
    "name": "Primary navigation",
    "items": [
        {
            "label": "About",
            "url": "/about",
            "target": null,
            "title_attr": null,
            "css_class": null,
            "rel": null,
            "description": null,
            "children": []
        }
    ]
}
```

`items` is the resolved tree: page items carry the page's current URL, and items whose page is
gone or unpublished are left out, exactly as on the rendered site. An unknown handle returns
`404` with `{"message": "Menu not found."}`.

## Menus in site kits

Site kits carry menus under `menus`, with page items referenced by slug rather than id, so a menu
moves between environments intact. Applying a kit replaces the tree of every menu it contains.
See [Site kits](/docs/pages-site-kits).
