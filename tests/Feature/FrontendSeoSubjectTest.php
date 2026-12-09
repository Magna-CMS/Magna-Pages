<?php

declare(strict_types=1);

namespace Magna\Pages\Tests\Feature;

use DateTimeImmutable;
use Illuminate\Support\Facades\View;
use Magna\Frontend\FrontendPage;
use Magna\Frontend\FrontendPageRegistry;
use Magna\Seo\Contracts\ResolvesSubjectsByPath;
use Magna\Seo\Contracts\SeoSubjectSource;
use Magna\Seo\Enums\SubjectType;
use Magna\Seo\Registry\SeoSourceRegistry;
use Magna\Seo\Subjects\SeoSubject;
use Magna\Seo\Support\SeoMetaRepository;
use Magna\Settings\UrlSettings;
use Magna\Testing\PluginTestCase;
use Magna\Users\User;

/**
 * A plugin frontend page drawn in the site shell gets the head of whichever SEO
 * source claims its path — that source's own subject and that subject's stored
 * override, in full — without Pages knowing what the plugin is. A path no
 * source claims keeps the minimal subject.
 */
final class FrontendSeoSubjectTest extends PluginTestCase
{
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        if (devPluginManifest('magna-cms/seo') === null || ! interface_exists(ResolvesSubjectsByPath::class)) {
            $this->markTestSkipped('Needs Magna SEO 1.3 (path resolution) in this checkout.');
        }

        $this->enablePlugin('magna-cms/pages');
        $this->enablePlugin('magna-cms/seo');
        $this->app['env'] = 'production';

        $urls = UrlSettings::get();
        $urls->frontend_url = 'https://site.test';
        $urls->save();

        $views = sys_get_temp_dir().'/magna-pages-frontend-seo-'.getmypid();
        if (! is_dir($views)) {
            mkdir($views, 0777, true);
        }
        file_put_contents($views.'/story.blade.php', '<p>A story.</p>');
        View::addNamespace('frontend-seo-test', $views);

        $this->app->make(FrontendPageRegistry::class)->register(new FrontendPage(
            path: 'stories/{slug}',
            name: 'test.story',
            title: 'Story',
            view: 'frontend-seo-test::story',
        ));

        $this->owner = User::factory()->create();
        $this->app->make(SeoSourceRegistry::class)->register($this->source((string) $this->owner->getKey()));
    }

    private function source(string $modelId): SeoSubjectSource
    {
        return new class($modelId) implements ResolvesSubjectsByPath, SeoSubjectSource
        {
            public function __construct(private readonly string $modelId) {}

            public function handle(): string
            {
                return 'stories';
            }

            public function label(): string
            {
                return 'Stories';
            }

            public function resolve(string $id): ?SeoSubject
            {
                return null;
            }

            public function chunk(callable $callback, int $size = 500): void {}

            public function modelClass(): string
            {
                return User::class;
            }

            public function subjectForPath(string $path, int $page = 1): ?SeoSubject
            {
                return $path === '/stories/claimed' ? new SeoSubject(
                    key: 'stories:claimed',
                    type: SubjectType::Article,
                    url: 'https://site.test/stories/claimed',
                    title: 'A claimed story',
                    locale: 'en',
                    indexable: true,
                    updatedAt: new DateTimeImmutable('2026-12-01T00:00:00+00:00'),
                    excerpt: 'What the source says about it.',
                    publishedAt: new DateTimeImmutable('2026-11-30T00:00:00+00:00'),
                    modelId: $this->modelId,
                ) : null;
            }
        };
    }

    public function test_a_claimed_path_gets_its_sources_subject(): void
    {
        $html = (string) $this->get('/stories/claimed')->assertOk()->getContent();

        $this->assertStringContainsString('<link rel="canonical" href="https://site.test/stories/claimed">', $html);
        $this->assertStringContainsString('<meta property="og:type" content="article">', $html);
        $this->assertStringContainsString('<meta property="article:published_time" content="2026-11-30T00:00:00+00:00">', $html);
        $this->assertStringContainsString('<meta name="description" content="What the source says about it.">', $html);
        $this->assertStringContainsString('"@type":"BlogPosting"', $html);
    }

    public function test_a_claimed_subjects_stored_override_applies_in_full(): void
    {
        $this->app->make(SeoMetaRepository::class)->upsert(User::class, (string) $this->owner->getKey(), [
            'title' => 'Overridden title',
            'canonical_url' => 'https://elsewhere.test/story',
            'robots_index' => false,
            'og_title' => 'Shared title',
            'twitter_title' => 'Tweeted title',
        ]);

        $html = (string) $this->get('/stories/claimed')->assertOk()->getContent();

        $this->assertStringContainsString('<title>Overridden title</title>', $html);
        $this->assertStringContainsString('<link rel="canonical" href="https://elsewhere.test/story">', $html);
        $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $html);
        $this->assertStringContainsString('<meta property="og:title" content="Shared title">', $html);
        $this->assertStringContainsString('<meta name="twitter:title" content="Tweeted title">', $html);
    }

    public function test_an_unclaimed_path_keeps_the_minimal_subject(): void
    {
        $html = (string) $this->get('/stories/unclaimed')->assertOk()->getContent();

        $this->assertStringContainsString('<link rel="canonical" href="https://site.test/stories/unclaimed">', $html);
        $this->assertStringContainsString('<meta property="og:type" content="website">', $html);
        $this->assertStringNotContainsString('BlogPosting', $html);
    }
}
