<?php

declare(strict_types=1);

namespace Magna\Pages\Render;

use Magna\Content\Entry;
use Magna\Content\EntryStatus;
use Magna\Frontend\LocaleUrls;
use Magna\Pages\Routing\FrontPage;

/**
 * A page's published translations as locale => site-relative URL — what the
 * locale-switcher block and the layout's hreflang links render. Empty for
 * anything that is not a translated entry.
 *
 * The home page's translations point at the locale roots ("/", "/ml"), not
 * at their slugs: the root is the address the home page is served and
 * indexed at, and an hreflang cluster that never names the URL being read
 * is ignored by search engines. The slug form is kept only when something
 * else owns "/" (see FrontPage).
 */
final class LocaleAlternates
{
    public function __construct(
        private readonly LocaleUrls $urls,
        private readonly FrontPage $frontPage,
    ) {}

    /**
     * @return array<string, string> locale => site-relative URL
     */
    public function forEntry(?Entry $context): array
    {
        $group = $context?->translation_group;
        $handle = $context?->getHandle();
        if (! is_string($group) || $group === '' || ! is_string($handle)) {
            return [];
        }

        $fallback = $this->urls->fallback();
        // Every sibling shares the group, so one answer covers them all.
        $atRoot = $this->frontPage->isHome($context) && $this->frontPage->servesRoot();

        $alternates = [];
        foreach (Entry::type($handle)
            ->where('translation_group', $group)
            ->where('status', EntryStatus::Published->value)
            ->orderBy('locale')
            ->get() as $sibling) {
            $locale = $sibling->getAttribute('locale');
            // A row with no locale recorded IS the fallback locale
            // (EntryManager stores '' when a create names none).
            $locale = is_string($locale) && $locale !== '' ? $locale : $fallback;
            if ($atRoot) {
                $alternates[$locale] = $this->urls->urlFor($locale, '');

                continue;
            }

            $path = $sibling->getAttribute('path') ?? $sibling->getAttribute('slug');
            if (is_string($path) && $path !== '') {
                $alternates[$locale] = $this->urls->urlFor($locale, $path);
            }
        }

        return $alternates;
    }
}
