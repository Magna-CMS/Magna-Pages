<?php

declare(strict_types=1);

namespace Magna\Pages\Routing;

use Illuminate\Support\Facades\Route;
use Magna\Content\Entry;
use Magna\Pages\PagesSettings;

/**
 * The site's front page: which entries are it, and whether the page router
 * owns the root URL it lives at.
 *
 * The home page has two addresses the router answers: the root ("/", "/ml")
 * and its own slug ("/home", "/ml/home"). Only the root is its real URL.
 * Search engines that are handed the slug form — in hreflang links, or by
 * a crawl that found it — index the home page twice and drop the language
 * cluster, because no alternate in it is the URL being served.
 *
 * The root only counts when the page router answers it. A panel or other
 * route mounted at "/" means the home page is reachable at its slug alone,
 * so every caller keeps the slug in that case.
 */
final class FrontPage
{
    private ?bool $rootClaimed = null;

    /** @var array<string, string|null> home page id => translation_group */
    private array $groups = [];

    /**
     * Whether the entry is the configured home page or one of its
     * translations.
     */
    public function isHome(?Entry $entry, ?PagesSettings $settings = null): bool
    {
        if ($entry === null || $entry->getHandle() !== 'page') {
            return false;
        }

        $id = ($settings ?? PagesSettings::get())->home_page_id;
        if ($id === null || $id === '') {
            return false;
        }

        if ($entry->getKey() === $id) {
            return true;
        }

        $group = $entry->translation_group;

        return is_string($group) && $group !== '' && $this->groupOf($id) === $group;
    }

    /**
     * Whether a route other than the page fallback answers GET /.
     *
     * Asked of the router rather than of any one package: a panel, a
     * marketing controller or another plugin could all be the thing sitting
     * on the root. The page fallback's own URI is a placeholder, never a
     * literal "/".
     */
    public function rootIsClaimed(): bool
    {
        // Memoised: the route table cannot change mid-request, and this
        // walks all of it.
        if ($this->rootClaimed !== null) {
            return $this->rootClaimed;
        }

        $claimed = false;
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if ($route->uri() === '/' && in_array('GET', $route->methods(), true)) {
                $claimed = true;
                break;
            }
        }

        return $this->rootClaimed = $claimed;
    }

    /** Whether the home page is served at the root, so links should use it. */
    public function servesRoot(): bool
    {
        return ! $this->rootIsClaimed();
    }

    private function groupOf(string $id): ?string
    {
        // One lookup per home page id, however many entries are asked about.
        if (! array_key_exists($id, $this->groups)) {
            $value = Entry::type('page')->whereKey($id)->value('translation_group');
            $this->groups[$id] = is_string($value) ? $value : null;
        }

        return $this->groups[$id];
    }
}
