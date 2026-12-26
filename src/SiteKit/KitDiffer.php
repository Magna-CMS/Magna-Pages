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
     * Patterns compare by name, as sync upserts them: a kit pattern whose
     * kind or document differs from the local one of that name is changed.
     * Rows sync would skip as malformed are skipped here too.
     *
     * @return array<string, list<string>>
     */
    public function patterns(mixed $kitRows): array
    {
        $local = [];
        foreach (Pattern::query()->get() as $pattern) {
            $local[(string) $pattern->name] = [(string) $pattern->kind, $this->canonical($pattern->document)];
        }

        $added = $changed = $seen = [];
        foreach (is_array($kitRows) ? $kitRows : [] as $row) {
            if (! is_array($row) || ! is_string($row['name'] ?? null) || ! is_string($row['kind'] ?? null) || ! is_array($row['document'] ?? null)) {
                continue;
            }
            $name = trim($row['name']);
            $seen[] = $name;

            if (! array_key_exists($name, $local)) {
                $added[] = $name;
            } elseif ($local[$name] !== [$row['kind'], $this->canonical($row['document'])]) {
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
     * The kit's settings that sync would write with a different value. Only
     * the keys sync itself honours count: a page slug it cannot resolve, or
     * a maintenance flag the kit does not mention, leaves the site alone.
     *
     * @param  list<string>  $kitPageSlugs  slugs of the pages the kit itself carries
     * @return array<string, list<string>>
     */
    public function settings(mixed $kitSettings, array $kitPageSlugs): array
    {
        $kitSettings = is_array($kitSettings) ? $kitSettings : [];
        $current = PagesSettings::get();
        $changed = [];

        foreach (['home_page_slug' => $current->home_page_id, 'not_found_page_slug' => $current->not_found_page_id] as $key => $currentId) {
            $wanted = $kitSettings[$key] ?? null;
            if (! is_string($wanted) || $wanted === '') {
                continue;
            }
            $resolvable = $this->slugs->idForSlug($wanted) !== null || in_array($wanted, $kitPageSlugs, true);
            if ($resolvable && $wanted !== $this->slugs->slugForId($currentId)) {
                $changed[] = $key;
            }
        }

        if (array_key_exists('maintenance_mode', $kitSettings) && (bool) $kitSettings['maintenance_mode'] !== $current->maintenance_mode) {
            $changed[] = 'maintenance_mode';
        }

        if (is_array($kitSettings['collection_mounts'] ?? null)
            && $this->canonical(array_values(array_filter($kitSettings['collection_mounts'], 'is_array'))) !== $this->canonical($current->collection_mounts)) {
            $changed[] = 'collection_mounts';
        }

        return ['added' => [], 'changed' => $changed, 'localOnly' => []];
    }

    /** A stable string for a decoded JSON value: object keys sorted, list order kept. */
    private function canonical(mixed $value): string
    {
        return (string) json_encode($this->sorted($value));
    }

    private function sorted(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $value = array_map($this->sorted(...), $value);
        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}
