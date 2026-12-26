<?php

declare(strict_types=1);

namespace Magna\Pages\SiteKit;

use Magna\Content\Entry;

/**
 * Page nesting in a site kit: the `parent` key.
 *
 * A kit page row may say `"parent": "case-studies"` — the parent page's slug
 * — or, where a slug repeats under different parents, its full path
 * (`"parent": "work/case-studies"`). Like every other cross-reference in a
 * kit it names, never ids: ids are environment facts.
 *
 *   • key absent     → the page's parent is left as it is (updates are
 *                      partial, so an older kit never un-nests a page);
 *   • null or ""     → the page moves to the top level;
 *   • a reference    → the page nests under it, resolved in the row's own
 *                      locale first, then the fallback locale's page;
 *   • unresolvable   → treated as absent: created at the top level, an
 *                      existing page left where it is.
 *
 * Rows are applied parents-first (ordered()), so a kit may list a child
 * before its parent and still nest; a parent the kit does not carry is looked
 * up among the site's existing pages.
 */
final class KitPageParents
{
    public function __construct(private readonly PageSlugs $slugs) {}

    /**
     * The page rows reordered so each row naming a parent in the same kit
     * comes after that parent; otherwise the kit's own order is kept.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    public function ordered(array $rows): array
    {
        $index = [];
        foreach ($rows as $i => $row) {
            $locale = self::localeOf($row);
            foreach (['slug', 'path'] as $key) {
                if (is_string($row[$key] ?? null) && $row[$key] !== '') {
                    $index[$row[$key].'@'.$locale] ??= $i;
                }
            }
        }

        $ordered = [];
        $seen = [];
        $visit = function (int $i) use (&$visit, &$ordered, &$seen, $rows, $index): void {
            if (isset($seen[$i])) {
                return; // done, or an ancestor on the current walk (a cycle)
            }
            $seen[$i] = true;

            $parent = self::reference($rows[$i]);
            if ($parent !== null) {
                // A path reference ends in the parent's own slug, which is
                // what a kit row without a `path` is indexed by.
                $locale = self::localeOf($rows[$i]);
                $slug = basename($parent);
                $at = $index[$parent.'@'.$locale] ?? $index[$slug.'@'.$locale] ?? $index[$parent.'@'] ?? $index[$slug.'@'] ?? null;
                if ($at !== null) {
                    $visit($at);
                }
            }

            $ordered[] = $rows[$i];
        };

        foreach (array_keys($rows) as $i) {
            $visit($i);
        }

        return $ordered;
    }

    /**
     * The entry data with `parent_id` set from the row's `parent` key, per
     * the rules in the class docblock. Templates have no tree: untouched.
     *
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function resolveInto(string $type, array $row, array $data): array
    {
        if ($type !== 'page' || ! array_key_exists('parent', $row)) {
            return $data;
        }

        $reference = self::reference($row);
        if ($reference === null) {
            $data['parent_id'] = null;

            return $data;
        }

        $parentId = $this->resolve($reference, self::localeOf($row));
        if ($parentId !== null) {
            $data['parent_id'] = $parentId;
        }

        return $data;
    }

    /**
     * An export row with its `parent` key: the parent's path, which names it
     * unambiguously (a top-level parent's path is its slug).
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function exportRow(Entry $entry, array $row): array
    {
        $parentId = $entry->parent_id;
        if ($entry->getHandle() !== 'page' || $parentId === null || $parentId === '') {
            return $row;
        }

        $path = Entry::type('page')->whereKey($parentId)->first()?->path;
        if (is_string($path) && $path !== '') {
            $row['parent'] = $path;
        }

        return $row;
    }

    private function resolve(string $reference, string $locale): ?string
    {
        $column = str_contains($reference, '/') ? 'path' : 'slug';

        $id = Entry::type('page')
            ->where($column, $reference)
            ->where('locale', $locale)
            ->whereNull('draft_of')
            ->orderBy('id')
            ->first()?->getKey();

        if (is_string($id)) {
            return $id;
        }

        // A localized row whose parent exists only in the fallback locale.
        return $column === 'slug' && $locale !== '' ? $this->slugs->idForSlug($reference) : null;
    }

    /** @param array<string, mixed> $row */
    private static function reference(array $row): ?string
    {
        $parent = $row['parent'] ?? null;

        return is_string($parent) && trim($parent, '/ ') !== '' ? trim($parent, '/ ') : null;
    }

    /** @param array<string, mixed> $row */
    private static function localeOf(array $row): string
    {
        return is_string($row['locale'] ?? null) ? $row['locale'] : '';
    }
}
