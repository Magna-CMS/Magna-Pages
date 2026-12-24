# Using Magna Pages

> **Alpha.** Magna Pages is in alpha: screens and workflows can change between releases. Back up
> before updating.

This page covers the screens you use day to day. The builder itself has its own page:
[The visual builder](/docs/pages-builder).

## The Pages screen

Open **Site** → **Pages** (needs `pages.content`).

### Create a page

Type a title under **New page** and choose one of:

- **Create & open builder**: creates an empty draft page and opens it in the builder.
- **Create with fields**: opens core's entry form for the **Page** type, where you fill in the
  fields (title, slug, SEO title, meta description and the block content) without the builder.

The slug is generated from the title. Pages are hierarchical, so a page under a parent page is
served at the parent's path plus its own slug.

### The page tree

On a site with up to 300 pages, the table shows every page as a tree, each child indented under its
parent. To nest a page, drag it onto the page it should go under; to move it back to the top level,
drag it onto the **Drop here to move to the top level** strip that appears while dragging. **Move**
on a row does the same without dragging: pick the new parent (or **Top level**) and click **Move**.

Moving a page changes its URL and the URLs of every page under it. The old addresses redirect to
the new ones with a 301. A page cannot be moved under itself or under one of its own children, and
a move that would give two pages the same URL is refused with a notice.

The parent can also be set from **Edit fields**, in the **Parent** field of core's entry form.

### Recent pages

While you search, and on sites with more than 300 pages, the table lists the 25 most recently
changed pages, newest first. Use **Search pages…** to filter by title. When there are more, **See
all pages** opens core's full entry list for the Page type.

Each row shows the title, path, status and when it last changed, with these actions:

| Action | What it does |
|---|---|
| **Open builder** | Opens the page in the visual builder |
| **Edit fields** | Opens core's entry form for the page |
| **Move** | Opens the **Move under** bar (tree only) |
| **View** | Opens the public page in a new tab (published pages only) |

Two extra badges can appear beside the status:

- **review**: a publish request is waiting in the review queue.
- A blue badge such as `style · style:mobile · header`: this page has its own page-level settings
  that override the theme or the site default (a background per device, or its own header or
  footer). Open the builder's **Page** tab to see or clear them.

### Headers, footers & parts

The lower half of the screen lists template parts and popups. See
[Templates and parts](/docs/pages-templates).

## Publishing

A page is a draft until it is published.

- With `pages.publish`, use **Publish** (or **Republish**) in the builder's top bar.
- Without it, the same button reads **Request publish**. It sends the page to the review queue,
  optionally with a note for the reviewer, and then reads **Publish requested**. A page can have only one open
  request at a time.

Publishing needs the edit lock: you cannot publish a page someone else is editing. See
[Edit locks](/docs/pages-builder#edit-locks).

Once published, renaming a page's slug records an automatic `301` redirect from the old address.
Renaming back again removes the now-reversed redirect, and a chain of renames always redirects
straight to the latest address. A live page always wins over a redirect.

## Review queue

Open **Site** → **Review queue** (needs `pages.publish`). Each waiting request shows the page,
who asked, how long ago, and their note. Oldest requests come first.

| Action | What it does |
|---|---|
| **Open in builder** | Opens the page so you can look at it or change it |
| **Approve & publish** | Publishes the page under your name. Approving and publishing are one step. |
| **Return** | Sends the request back to the editor with the text you type in **What should change?** |

When nothing is waiting, the screen says **Nothing waiting for review.**

## Revisions and comments

Every save is a revision. In the builder, the **History** drawer lists revisions; you can preview
any of them beside the current canvas and restore one. Restoring needs the edit lock, and the state before the restore is kept as a revision too, so a restore can be undone.

The **Comments** drawer holds comments for the page. A comment can be pinned to a block, and
clicking it selects that block. Resolve a comment when it is dealt with.

## Experiments

**Site** → **Experiments** (needs `pages.publish`) shows A/B results for sections.

Sections that share an experiment name are variants of it. A section joins an experiment through
the `experiment` and `variant` keys in its settings in the page document; the builder does not
currently offer fields for them, so they arrive through a site kit or a theme. Names may contain
letters, digits, `_` and `-`, up to 64 characters.

Every visitor is assigned one variant and keeps it. A click on any element marked
`data-magna-goal` inside the variant they saw counts as a conversion. The screen lists each
variant's **Exposures**, **Conversions** and **Rate**, and **Reset** sets an experiment's counters
back to zero. Counters store numbers only, nothing about the visitor.

An experiment appears on the screen as soon as a page declaring it is rendered.

## Scheduled design changes

**Site** → **Scheduled design** (needs `pages.design`) lets you schedule a set of design-token
values to take over the site between two moments, for example a sale palette from Friday to
Monday.

1. Under **Schedule a change**, enter a **Label**, a **Starts** time and, if it should stop, **Ends (optional)**.
2. Fill in the tokens you want to change. Only variables the active theme declares are offered,
   and each shows its current value as a placeholder.
3. Click **Schedule**.

When several schedules are in force at once, the one that started most recently wins. **Cancel**
removes a schedule. You need an active theme; without one the screen says **No active theme**.

## Maintenance mode

Turn on **Maintenance mode** under **Site settings** → **Availability**. Visitors who are not
signed in get a "Down for maintenance" page with status `503`. Signed-in users and the admin
panel are unaffected.
