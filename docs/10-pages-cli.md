# Command reference

> **Alpha.** Magna Pages is in alpha: command names, arguments and output can change between
> releases. Back up before running `magna:site:sync` on a site with real content.

Magna Pages adds these Artisan commands. Everyday work does not need a terminal; the commands are
for moving a site between environments, theme and block development, and maintenance. Run them
from the root of your Magna install.

| Command | Purpose |
|---|---|
| `magna:site:export {path}` | Write the site as a site-kit JSON file |
| `magna:site:diff {path}` | Show what applying a site kit would change |
| `magna:site:sync {path}` | Apply a site kit (upserts only) |
| `magna:theme:check {theme?}` | Audit one installed theme, or all of them |
| `magna:theme-addon:make {name} {--extends=*} {--pairs-with=*}` | Scaffold a theme addon |
| `magna:block:check {path}` | Validate a `block.json` definition |
| `magna:pages:demo {--force}` | Install the demo site |
| `magna:pages:cache-prune` | Delete expired page-cache rows |
| `magna:pages:prune-fixtures {--dry-run} {--quiet-unless-found}` | Delete pages left behind by the plugin's browser test suite |
| `magna:pages:e2e-user {--password=e2e-password}` | Create the browser test suite's user (not for production) |

## Site kits

The three site commands form a promotion workflow: export on the source, diff on the target,
then sync on the target. The format and the exact rules are in [Site kits](/docs/pages-site-kits).

### magna:site:export

```bash
php artisan magna:site:export {path : File to write the site-kit JSON to}
```

Exports pages, templates, menus, patterns, the site-kit settings and every registered plugin
section to `path` as pretty-printed JSON. An existing file is overwritten. Prints
`Site kit written to {path}.` or, on failure, `Could not write {path}.`

```bash
php artisan magna:site:export storage/app/site-kit.json
```

### magna:site:diff

```bash
php artisan magna:site:diff {path : Site-kit JSON file to compare against}
```

Changes nothing. For each collection (`pages`, `templates`, `menus`, then each plugin section) it
prints the keys that are `added`, `changed` or `localOnly`, then a total:
`Nothing to apply.` or `N item(s) would be applied by magna:site:sync.` Kit sections that no enabled
plugin on this site claims are listed in a warning.

```bash
php artisan magna:site:diff storage/app/site-kit.json
```

### magna:site:sync

```bash
php artisan magna:site:sync {path : Site-kit JSON file to apply}
```

Applies the kit in one transaction and flushes the page cache. It creates and updates; it never
deletes. On success it prints a line like:

```text
Applied: 3 created, 5 updated, 2 menu(s) synced, 1 pattern(s).
```

followed by one line per plugin section applied, and a warning naming any kit sections that were
skipped because no enabled plugin claims them.

If the file cannot be read or is not JSON, it prints `Could not read a site-kit from that path.`
If anything fails while applying (including a file that is not a `magna-site-kit` version `1`
bundle), it prints `Nothing applied:` and the reason, and the site is unchanged.

```bash
php artisan magna:site:diff storage/app/site-kit.json
php artisan magna:site:sync storage/app/site-kit.json
```

## Themes and blocks

### magna:theme:check

```bash
php artisan magna:theme:check {theme? : vendor/name of one theme; omit to check all installed}
```

Audits theme packages: the manifest, design tokens, and the restricted rules for theme views. Each
theme is listed as clean or with its findings, each marked `error` or `warn` with the file it
concerns. Exits with failure when there is at least one error. Themes uploaded as a zip through the
admin panel are checked by the same auditor before they are installed, on a core version that
supports it.

### magna:theme-addon:make

```bash
php artisan magna:theme-addon:make {name : vendor/name for the addon} {--extends=* : Host theme name, or * for any theme} {--pairs-with=* : Plugin(s) whose blocks this addon styles}
```

Scaffolds a theme addon in the themes directory: a `theme.json` of type `magna-theme-addon` with
`extends` and `pairsWith`, an empty `views/blocks/` folder for the paired plugin's block views, and
a `tokens.json` for additional tokens (a token the host theme already declares is ignored).

- `name` must be `vendor/name`.
- At least one `--pairs-with` is required.
- Without `--extends`, the addon extends any theme (`*`).
- It refuses to overwrite an existing directory.

```bash
php artisan magna:theme-addon:make acme/forms-styles --extends=magna-cms/launch --pairs-with=magna-cms/forms
```

Run `magna:theme:check` on the addon when you have added its views.

### magna:block:check

```bash
php artisan magna:block:check {path : Path to a block.json file}
```

Parses the definition and reports its handle, label, category and field count. It warns about a
required field with no default, prints the permission needed to insert the block if it declares
one, and warns when there is no view at `resources/views/blocks/{handle}.blade.php` in the
parent of the folder that holds the `block.json` (for `x/blocks/block.json`, under `x/`). A missing file or one that does not parse is a failure; warnings are not.

## Maintenance

### magna:pages:demo

```bash
php artisan magna:pages:demo {--force : Seed even when pages already exist}
```

Installs a small demo site: published pages, a menu, the home-page setting and, when the Launch
theme is installed and no theme is active, activates it. Without `--force` it refuses to run if any
page exists. It needs the plugin to be enabled. Intended for trying the plugin on a scratch
install.

### magna:pages:cache-prune

```bash
php artisan magna:pages:cache-prune
```

Deletes expired page-cache rows and prints how many. The plugin schedules it hourly, which runs
only when the host has the scheduler cron entry:

```text
* * * * * php artisan schedule:run
```

### magna:pages:prune-fixtures

```bash
php artisan magna:pages:prune-fixtures {--dry-run : List what would be deleted without deleting it} {--quiet-unless-found : Say nothing when there is nothing to prune}
```

Deletes pages created by the plugin's own browser test suite, recognised by a slug that ends in a
13-digit timestamp. Use `--dry-run` first. You need it only if you run that test suite against an
install.

### magna:pages:e2e-user

```bash
php artisan magna:pages:e2e-user {--password=e2e-password}
```

Creates a user and role with all five Pages permissions for the plugin's browser test suite. It
refuses to run in the `production` environment, because the password is known.

## Related core command

The **Site settings** screen can move the admin panel to `/admin`. If you are locked out of the
panel after changing it, move the panel back to the root with core's command:

```bash
php artisan magna:panel:path --root
```
