<?php

declare(strict_types=1);

namespace Magna\Pages\Seo;

use DateTimeImmutable;
use Magna\Content\Entry;
use Magna\Frontend\RenderContext;
use Magna\Pages\Render\DocumentHeadContext;
use Magna\Pages\Render\DocumentHeadFragment;
use Magna\Seo\Contracts\ResolvesSubjectsByPath;
use Magna\Seo\Enums\SubjectType;
use Magna\Seo\Head\HeadHtmlRenderer;
use Magna\Seo\Head\SeoHeadRenderer;
use Magna\Seo\Models\SeoMeta;
use Magna\Seo\Registry\SeoSourceRegistry;
use Magna\Seo\Subjects\ResolvedSubject;
use Magna\Seo\Subjects\SeoSubject;
use Magna\Seo\Support\SeoMetaRepository;

/**
 * The `seo` head provider: Magna SEO's meta, canonical, share cards and
 * structured data printed into every rendered page.
 *
 * A page's own SEO title and description (the meta_title / meta_description
 * a site kit carries) reach SEO as its override, so a title written in full
 * by the author is printed verbatim rather than run through a template. An
 * explicit per-page SEO override still wins over both.
 *
 * Anything else drawn in the site shell (a plugin's frontend page, a
 * collection) is asked of SEO by path: the plugin whose source owns the URL
 * answers with its full subject — a blog post with its article metadata,
 * author and featured image, a listing as a collection with its own
 * pagination — and its stored per-entity override applies in full, exactly as
 * a page's does. Pages never learns what a blog post is. A path nobody claims
 * gets a minimal subject — canonical, share card, site image, verification —
 * so the whole site carries the same site-wide signals.
 */
final class PagesSeoHead
{
    public function __construct(
        private readonly PagesSeoSource $source,
        private readonly RenderContext $render,
    ) {}

    public function __invoke(DocumentHeadContext $context): ?DocumentHeadFragment
    {
        // Installed but disabled: the classes autoload, the plugin never booted.
        if (! app()->bound(SeoSourceRegistry::class)) {
            return null;
        }

        $entry = $context->entry;

        [$subject, $override] = $context->kind === DocumentHeadContext::KIND_PAGE && $entry instanceof Entry
            ? [$this->source->subjectFor($entry), $this->pageOverride($entry, $context)]
            : $this->frontend($context);

        $head = app(SeoHeadRenderer::class)->head($subject, $override);

        return new DocumentHeadFragment(app(HeadHtmlRenderer::class)->render($head), [
            'title' => true,
            'description' => isset($head->metaNames['description']),
            'alternates' => $head->alternates !== [],
            'icon' => isset($head->links['icon']),
            'canonical' => isset($head->links['canonical']),
        ]);
    }

    /**
     * The stored override if there is one, else an unsaved one — never written
     * back. The page's own fields fill whatever the override leaves blank.
     */
    private function pageOverride(Entry $entry, DocumentHeadContext $context): SeoMeta
    {
        $stored = app(SeoMetaRepository::class)->forModel($entry);
        $override = $stored !== null ? clone $stored : new SeoMeta;

        $this->fillBlanks($override, $context);

        // The not-found page answers a URL that does not exist. Whatever an
        // editor set, it must never be indexed as content.
        if ($context->isNotFound) {
            $override->robots_index = false;
        }

        return $override;
    }

    /**
     * The subject and override for anything drawn in the shell that is not a
     * page: the owning source's own subject when one claims the path, else the
     * minimal one.
     *
     * @return array{0: SeoSubject, 1: ?SeoMeta}
     */
    private function frontend(DocumentHeadContext $context): array
    {
        $resolved = $context->isNotFound ? null : $this->claimed($context);

        return $resolved !== null
            ? [$resolved->subject, $this->claimedOverride($resolved, $context)]
            : [$this->frontendSubject($context), $this->frontendOverride($context)];
    }

    /**
     * The subject a registered source serves at this request's path. Path
     * resolution arrived in SEO 1.3; an older SEO has no way to answer, and
     * every frontend page keeps the minimal subject it always had.
     */
    private function claimed(DocumentHeadContext $context): ?ResolvedSubject
    {
        if (! interface_exists(ResolvesSubjectsByPath::class)) {
            return null;
        }

        return app(SeoSourceRegistry::class)->resolvePath($this->path($context), $this->render->page());
    }

    /**
     * The claimed subject's stored override, in full — SEO title, canonical,
     * robots, Open Graph, Twitter, share images — never written back. What the
     * frontend page itself supplied fills only what the override leaves blank.
     */
    private function claimedOverride(ResolvedSubject $resolved, DocumentHeadContext $context): SeoMeta
    {
        $modelClass = $resolved->source->modelClass();
        $modelId = $resolved->subject->modelId;

        $stored = $modelClass !== null && $modelId !== null && $modelId !== ''
            ? app(SeoMetaRepository::class)->for($modelClass, $modelId)
            : null;
        $override = $stored !== null ? clone $stored : new SeoMeta;

        $this->fillBlanks($override, $context);

        return $override;
    }

    /** The document's own title and description, where the override has none. */
    private function fillBlanks(SeoMeta $override, DocumentHeadContext $context): void
    {
        if (trim((string) $override->title) === '' && $context->seoTitle !== '') {
            $override->title = $context->seoTitle;
        }

        if (trim((string) $override->description) === '' && $context->metaDescription !== '') {
            $override->description = $context->metaDescription;
        }
    }

    /** The request's site-relative path, leading slash, locale prefix kept. */
    private function path(DocumentHeadContext $context): string
    {
        return '/'.ltrim((string) parse_url($context->requestUrl, PHP_URL_PATH), '/');
    }

    private function frontendSubject(DocumentHeadContext $context): SeoSubject
    {
        $path = (string) parse_url($context->requestUrl, PHP_URL_PATH);

        return new SeoSubject(
            key: 'frontend:'.$path,
            type: SubjectType::Page,
            url: PagesSeoSource::absolute($path),
            title: $context->title,
            locale: str_replace('_', '-', app()->getLocale()),
            indexable: ! $context->isNotFound,
            updatedAt: new DateTimeImmutable,
            excerpt: $context->metaDescription !== '' ? $context->metaDescription : null,
        );
    }

    private function frontendOverride(DocumentHeadContext $context): ?SeoMeta
    {
        if ($context->seoTitle === '' && $context->metaDescription === '') {
            return null;
        }

        $override = new SeoMeta;
        $override->title = $context->seoTitle !== '' ? $context->seoTitle : null;
        $override->description = $context->metaDescription !== '' ? $context->metaDescription : null;

        return $override;
    }
}
