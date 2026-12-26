<?php

declare(strict_types=1);

namespace Magna\Pages\SiteKit;

use Magna\Content\Entry;
use Magna\Content\SchemaRegistry;
use Magna\Pages\Builder\Pattern;
use Magna\Pages\Menus\Menu;
use Magna\Pages\PagesSettings;

/**
 * What applying a site kit would change, row by row, without changing it.
 * Entries compare by slug@locale through KitComparer; menus report presence
 * only, because applying a menu always replaces its tree.
 */
final class KitDiffer
{
    public function __construct(
        private readonly SchemaRegistry $schemas,
        private readonly PageSlugs $slugs,
    ) {}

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

    /**
     * Patterns compare by name, the key applying upserts on. Rows apply
     * would skip as malformed are skipped here too, so the two agree.
     *
     * @param  list<mixed>  $kitPatterns
     * @return array<string, list<string>>
     */
    public function patterns(array $kitPatterns): array
    {
        $local = [];
        foreach (Pattern::query()->get() as $pattern) {
            $local[(string) $pattern->name] = KitComparer::patternStateOf(['kind' => $pattern->kind, 'document' => $pattern->document]);
        }

        $added = $changed = $seen = [];
        foreach ($kitPatterns as $row) {
            if (! is_array($row) || ! is_string($row['name'] ?? null) || ! is_string($row['kind'] ?? null) || ! is_array($row['document'] ?? null)) {
                continue;
            }
            $name = trim($row['name']);
            $seen[] = $name;

            if (! array_key_exists($name, $local)) {
                $added[] = $name;
            } elseif ($local[$name] !== KitComparer::patternStateOf($row)) {
                $changed[] = $name;
            }
        }

        return [
            'added' => $added,
            'changed' => $changed,
            'localOnly' => array_values(array_diff(array_keys($local), $seen)),
        ];
    }

    /**
     * The settings applying the kit would write, by kit key. Mirrors apply:
     * a page slug the kit names but this site cannot resolve is left alone,
     * maintenance mode only counts when the kit carries it, and collection
     * mounts only when the kit carries a list.
     *
     * @param  array<string, mixed>  $kitSettings
     * @return array<string, list<string>>
     */
    public function settings(array $kitSettings): array
    {
        $local = PagesSettings::get();
        $changed = [];

        foreach (['home_page_slug' => $local->home_page_id, 'not_found_page_slug' => $local->not_found_page_id] as $key => $currentId) {
            $id = $this->slugs->idForSlug($kitSettings[$key] ?? null);
            if ($id !== null && $id !== $currentId) {
                $changed[] = $key;
            }
        }

        if (array_key_exists('maintenance_mode', $kitSettings) && (bool) $kitSettings['maintenance_mode'] !== $local->maintenance_mode) {
            $changed[] = 'maintenance_mode';
        }

        if (is_array($kitSettings['collection_mounts'] ?? null)
            && KitComparer::canonical(array_values(array_filter($kitSettings['collection_mounts'], 'is_array'))) !== KitComparer::canonical($local->collection_mounts)) {
            $changed[] = 'collection_mounts';
        }

        return ['added' => [], 'changed' => $changed, 'localOnly' => []];
    }
}
