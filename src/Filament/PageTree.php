<?php

declare(strict_types=1);

namespace Magna\Pages\Filament;

use Magna\Content\Entry;

/**
 * The site's pages as an indented tree, for the Pages screen.
 *
 * Flattened depth-first so a view renders it as plain rows: each page
 * directly after its parent, siblings by position then title. A page whose
 * parent is not in the set (another locale, a row past the limit) is shown
 * at the top level rather than dropped — a page an editor cannot see is a
 * page they cannot move back.
 */
final class PageTree
{
    /** Sanity bound for the walk (matches the core hierarchy's depth cap). */
    private const MAX_DEPTH = 25;

    /**
     * @param  iterable<Entry>  $pages
     * @return list<array{page: Entry, depth: int}>
     */
    public static function flatten(iterable $pages): array
    {
        $byId = [];
        foreach ($pages as $page) {
            $byId[(string) $page->getKey()] = $page;
        }

        $children = [];
        foreach ($byId as $page) {
            $parent = $page->parent_id;
            $children[is_string($parent) && isset($byId[$parent]) ? $parent : ''][] = $page;
        }

        foreach ($children as &$siblings) {
            usort($siblings, fn (Entry $a, Entry $b): int => [(int) $a->position, self::title($a)] <=> [(int) $b->position, self::title($b)]);
        }
        unset($siblings);

        $rows = [];
        $seen = [];
        $walk = function (string $parentId, int $depth) use (&$walk, &$rows, &$seen, $children): void {
            foreach ($children[$parentId] ?? [] as $page) {
                $id = (string) $page->getKey();
                if (isset($seen[$id]) || $depth > self::MAX_DEPTH) {
                    continue;
                }
                $seen[$id] = true;
                $rows[] = ['page' => $page, 'depth' => $depth];
                $walk($id, $depth + 1);
            }
        };
        $walk('', 0);

        return $rows;
    }

    /**
     * The ids of a page and everything below it, read off flattened rows:
     * a subtree is the page plus the deeper rows that directly follow it.
     *
     * @param  list<array{page: Entry, depth: int}>  $rows
     * @return list<string>
     */
    public static function subtreeIds(array $rows, string $id): array
    {
        $ids = [];
        $depth = null;
        foreach ($rows as $row) {
            if ($depth !== null) {
                if ($row['depth'] <= $depth) {
                    break;
                }
                $ids[] = (string) $row['page']->getKey();
            } elseif ((string) $row['page']->getKey() === $id) {
                $depth = $row['depth'];
                $ids[] = $id;
            }
        }

        return $ids;
    }

    public static function title(Entry $page): string
    {
        $title = $page->getAttribute('title');

        return is_string($title) && $title !== '' ? $title : 'Untitled';
    }
}
