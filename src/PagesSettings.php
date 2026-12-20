<?php

declare(strict_types=1);

namespace Magna\Pages;

use Magna\Settings\Settings;

/**
 * Pages-domain site settings (settings group "pages" — audited, cached,
 * admin-editable via the core Settings infrastructure).
 *
 * Scope rule (10-REVIEW-RESOLUTIONS §A8): only Pages-domain scalars live
 * here. Host/URL facts (frontend URL, preview base, CDN) remain in core
 * UrlSettings — one owner for where the site lives, no drift.
 */
class PagesSettings extends Settings
{
    /** Entry id (page type) served at the site root; null = no home page yet. */
    public ?string $home_page_id = null;

    /** Entry id (page type) rendered for unknown URLs; null = plain 404. */
    public ?string $not_found_page_id = null;

    /** When true, the public site serves the maintenance holding page. */
    public bool $maintenance_mode = false;

    /**
     * Instant navigation feel on the public site: the top progress bar and
     * link prefetching (Speculation Rules + hover fallback), injected into
     * every rendered guest page. On by default; a site that wants neither
     * turns both off here with one switch.
     */
    public bool $navigation_feedback = true;

    /**
     * How the site reads: `system` follows the visitor's preference,
     * `light` and `dark` pin it.
     *
     * Expressed entirely in CSS — all three readings are emitted into one
     * body, so the page stays identical for every visitor and the shared
     * cache still applies. Choosing per visitor on the server would cost
     * that cache, which is too much to pay for a palette.
     */
    public string $color_scheme = 'system';

    /**
     * The site's default header and footer, as `pages_template` entry ids.
     *
     * A page may name its own and override these; null here means fall
     * back to a part whose slug is literally "header" or "footer", which is
     * how every site chose its chrome before this existed and therefore
     * how every existing site must keep working.
     */
    public ?string $default_header_id = null;

    public ?string $default_footer_id = null;

    /**
     * Content types mounted on the public site, as a list of
     * {type, prefix} maps — e.g. [{"type": "article", "prefix": "blog"}]
     * serves /blog (archive) and /blog/{slug} (single). Only types whose
     * schema declares publiclyRenderable mount (§C4); CollectionMounts
     * validates on read, so a stale row cannot expose a type.
     *
     * @var list<array{type: string, prefix: string}>
     */
    public array $collection_mounts = [];

    /**
     * Third-party scripts on the public site, consent-gated (§F consent
     * registry): {handle, label, category, src}. Category `necessary`
     * loads always; `analytics` and `marketing` render INERT and only
     * activate client-side after the visitor consents — consent is a
     * per-browser fact, so cached pages stay shared.
     *
     * @var list<array{handle: string, label: string, category: string, src: string}>
     */
    public array $integrations = [];
}
