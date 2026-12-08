# The visual builder

> **Alpha.** Magna Pages is in alpha. The builder is the part most likely to change between
> releases, and some edits can still be lost (for example a setting changed while the canvas is
> reloading). Back up before updating and check your pages after each update.

The builder edits pages, template parts (headers, footers, generic parts) and popups. Open it with
**Open builder** on the **Site** → **Pages** screen, or go to `/pages-builder/edit/{id}`. You need
`pages.content` to open it; what you may change inside it depends on your other permissions (see
[Installation](/docs/pages-installation#permissions)).

## How the canvas works

The canvas is your real page, loaded through the real route and drawn by the same renderer and
theme views a visitor gets. It is not a separate preview. What you see while editing is what
ships. The trade-off is that the canvas is a full page render, so it is heavier than a simulated
preview.

Each edit is sent to the server as a small patch. The server classifies it (content, structure,
style, binding, condition or lock), checks your permission for that kind of edit, applies it to a
copy, validates the resulting document and only then saves it.

## Layout of the screen

### Top bar

| Control | What it does |
|---|---|
| Title and status | The document's title and its status (`draft` or `published`) |
| **Undo** / **Redo** | Step through your edits |
| **Delete** | Delete the selection |
| **Save as pattern** | Save the selected section or block to your pattern library (needs `pages.layout`) |
| **Export** | Download the document as a cloud-library asset file |
| Save state | **Saved**, **Saving…**, or **Offline — N changes pending** when the connection drops |
| **View page** | Open the public page |
| **Publish** / **Republish** | Publish (needs `pages.publish`) |
| **Request publish** | Shown instead of Publish without `pages.publish`; asks for an optional note for the reviewer |

### The side panel

The side panel has three tabs:

- **Add**: what you can insert, in three tabs:
  - **elements**: every installed block, grouped by category, with a search box. At the top,
    **Add section** and a structure picker ("Pick a column structure to start a row").
  - **patterns**: sections and blocks saved with **Save as pattern**, and patterns a site kit or
    theme installed.
  - **cloud**: the cloud library served by the Magna hub. The site fetches it on your behalf; if
    the hub cannot be reached the library is simply empty and the builder keeps working.
- **Edit**: the inspector for the selected node, with **Content**, **Style** and **Advanced** tabs
  (a block's own schema decides which content fields appear).
- **Page**: the page's own settings: its background and other page-level styles, and its
  **Header & footer** choice.

The panel can be collapsed to give the canvas more width.

### The viewport bar

Above the canvas are two switches:

- **Preview width**: desktop (full width), tablet (768px) and mobile (390px).
- **Preview colour scheme**: system, light and dark.

These are not only previews. **Style edits write to the view you are looking at**: with tablet
selected, a spacing change applies to tablet and narrower; with dark selected, a colour applies to
the dark scheme. Desktop writes the base style.

### The dock

A dock along the bottom opens drawers over the canvas:

| Drawer | Contents |
|---|---|
| **Navigator** | The document as a tree of sections, columns and blocks; click an entry to select it |
| **Design** | Site-wide design tokens (see below) |
| **Checks** | Accessibility findings and a performance summary for this page |
| **History** | Revisions: preview and restore |
| **Comments** | Comments on this page, optionally pinned to a block |

## Editing

- **Select** by clicking on the canvas. The **Edit** tab opens on the selection.
- **Edit text in place** by double-clicking it. **Ctrl Enter** finishes the edit; **Esc**
  abandons it. A block can declare which of its fields are editable this way.
- **Right-click** a node for its actions.
- **Drag** blocks from the **Add** panel onto the canvas, or move existing nodes between columns.
- **Copy** and **paste** with **Ctrl C** and **Ctrl V**. Pasted content is checked against your
  permissions like any other edit.

Press **?** in the builder for the full shortcut list, and **Ctrl K** for the command palette.

| Keys | Action |
|---|---|
| Ctrl K | Open the command palette |
| ? | Show the shortcut list |
| Esc | Close what is open |
| Ctrl Z / Ctrl Shift Z | Undo / redo |
| Ctrl C / Ctrl V | Copy the selection / paste into the selection |
| Delete | Delete the selection |
| Double click | Edit text where it sits |
| Right click | Actions for the node under the pointer |

### Structure

A document is a list of **sections**. Each section is a row of **columns** on a 12-column grid,
and each column holds **blocks**. Blocks marked as containers (such as core's **Container**) can
hold other blocks. Column spans must add up to 12; the server refuses a document that breaks this
or nests too deeply. The column controls let you add and remove columns, set their spans, and
decide whether a row stacks on mobile.

### Section settings (Advanced tab)

For a selected section, the **Advanced** tab offers:

- **Show when**: an **Audience** (**Everyone**, **Guests only** or **Signed-in only**) and an
  optional **From** / **Until** window. Plugins can contribute further conditions, listed under
  **Also show only when**.
- Space-separated CSS classes. A theme's bands and section styles are chosen here.
- An anchor, which becomes the section's `id` so a link such as `/pricing#anchor` lands on it.
- Custom CSS declarations for the section's own element. Functions other than `var(--token)` are
  dropped at render.

### Dynamic values

A field can be bound to a value resolved at render time instead of literal text:

- `site.name`: the site name from **Site settings**.
- `entry.*`: an allowlisted attribute of the page being rendered (offered as "Page ..." in the
  picker).
- `tag.*`: a dynamic tag. Pages registers `site.year` (**Current year**); other plugins can
  register more.

Inside text you can also type an inline tag token such as `{tag:site.year}`, which is replaced
when the page renders. A binding or tag whose source no longer exists renders as empty text, not
an error. Binding a field is a design-level edit and needs `pages.design`.

### Patterns

**Save as pattern** stores the selected section or block, after validating it, so it can be
inserted again from **Add** → **patterns**. Each insertion gets fresh ids. Deleting a pattern needs
`pages.layout`.

## Design

The **Design** drawer edits the active theme's design tokens (colours, type, spacing) for this
site. Typing previews the change immediately; nothing is stored until you click **Save styles**.
Only variables the active theme declares are accepted. Every save keeps the previous set as a
revision. A token change affects every page, so it needs `pages.design`.

To change tokens for a limited time, use **Scheduled design changes** instead (see
[Everyday use](/docs/pages-usage#scheduled-design-changes)).

## Page settings

The **Page** tab holds settings for the page as a whole:

- Page-level styles such as the background, written per device like any other style.
- **Header & footer**: **Site default**, **None — this page has no header** (or footer), or a
  specific published part. Drafts are listed with "(draft — publish to use)" and cannot be chosen.
  When a part is in use you can open it for editing from here.

Page settings need `pages.design` and the edit lock.

When you edit a header or footer from a page, a bar reads "Editing *name* — this header appears on
every page that uses it" with a **Back to the page** button, so you always know which document
your changes go to.

## Edit locks

Only one person edits a document at a time. Opening the builder takes the document's lock, and the
builder keeps it alive while the tab is open. A lock not refreshed for 90 seconds expires.

If someone else holds the lock, a bar says who is editing and that your changes will not save. Any
editor can click **Take over**; the previous holder's next save is then refused, so they find out
immediately instead of overwriting you. The lock is released when you close the builder.

Saving, publishing, page settings and restoring a revision all require the lock.

## Checks

The **Checks** drawer shows, for the page being edited:

- **Accessibility findings**, each with a severity and a code. Findings tied to a block can be
  clicked to select that block.
- **Performance**: page weight (gzipped), number of blocks and sections, number of images, and
  notes.

## History

The **History** drawer lists revisions with their author and time. Preview a revision to see it
rendered through the real theme beside the current canvas, and restore it if you want it back.
Restoring keeps the current state as a revision first.

## Editing without the builder

**Edit fields** on the **Pages** screen opens core's entry form. The page's block content is edited
there with core's block editor, which shows a themed live preview when Magna Pages is installed.
The structured editor respects the same edit lock as the builder.
