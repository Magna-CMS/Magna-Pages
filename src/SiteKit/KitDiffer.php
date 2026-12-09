<?php

declare(strict_types=1);

namespace Magna\Pages\SiteKit;

use Magna\Content\Entry;
use Magna\Content\SchemaRegistry;
use Magna\Pages\Menus\Menu;

/**
 * What applying a site kit would change, row by row, without changing it.
 * Entries compare by slug@locale through KitComparer; menus report presence
 * only, because applying a menu always replaces its tree.
 */
final class KitDiffer
{
    public function __construct(private readonly SchemaRegistry $schemas) {}

    /**
     * @param  list<array<string, mixed>>  $kitRows
     * @return array<string, list<string>>
     */
    public function entries(string $type, array $kitRows): array
    {
        $local = [];
        if ($this->schemas->has($type)) {
            foreach (Entry::type($type)->get() as $entry) {
                $slug = $entry->getAttribute('slug');
                $locale = $entry->getAttribute('locale');
                if (is_string($slug)) {
                    $local[$slug.'@'.(is_string($locale) ? $locale : '')] = KitComparer::entryRow($entry);
                }
            }
        }

        $added = $changed = [];
        $seen = [];
        foreach ($kitRows as $row) {
            $slug = $row['slug'] ?? null;
            if (! is_string($slug)) {
                continue;
            }
            $key = $slug.'@'.(is_string($row['locale'] ?? null) ? $row['locale'] : '');
            $seen[] = $key;

            if (! array_key_exists($key, $local)) {
                $added[] = $key;
            } elseif (KitComparer::compareTo($local[$key], $row) !== KitComparer::entryStateOf($row)) {
                $changed[] = $key;
            }
        }

        return [
            'added' => $added,
            'changed' => $changed,
            'localOnly' => array_values(array_diff(array_keys($local), $seen)),
        ];
    }

    /**
     * @param  list<array{handle: string, name: string, tree: list<array<string, mixed>>}>  $kitMenus
     * @return array<string, list<string>>
     */
    public function menus(array $kitMenus): array
    {
        $localHandles = Menu::query()->pluck('handle')->all();
        $kitHandles = array_column($kitMenus, 'handle');

        return [
            'added' => array_values(array_diff($kitHandles, $localHandles)),
            // Menu trees always sync (idempotent replace) — flag presence only.
            'changed' => array_values(array_intersect($kitHandles, $localHandles)),
            'localOnly' => array_values(array_diff($localHandles, $kitHandles)),
        ];
    }
}
