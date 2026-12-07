<?php

declare(strict_types=1);

namespace Magna\Pages\Tests\Feature;

use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;
use Magna\Content\Entry;
use Magna\Content\EntryManager;
use Magna\Pages\PagesSettings;
use Magna\Pages\Render\LocaleAlternates;
use Magna\Settings\LocalizationSettings;
use Magna\Settings\SettingsRepository;
use Magna\Testing\PluginTestCase;
use Magna\Users\User;

/**
 * The home page lives at its locale roots ("/", "/ml"). Its hreflang
 * alternates name those roots, and the slug addresses ("/home", "/ml/home")
 * move there for good — unless something else owns "/", in which case the
 * slug is the home page's only address and nothing changes.
 *
 * The test host mounts the admin panel at "/", so the tests that need the
 * page router to own the root take the panel's root route out first, which
 * is what a site with its panel at /admin looks like.
 */
final class FrontPageUrlTest extends PluginTestCase
{
    protected string $plugin = 'magna-cms/pages';

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        $locales = LocalizationSettings::get();
        $locales->available_locales = ['en', 'ml'];
        $locales->fallback_locale = 'en';
        $this->app->make(SettingsRepository::class)->persist($locales);

        $this->author = User::factory()->create();
    }

    /**
     * An English page and its published Malayalam translation.
     *
     * @return array{0: Entry, 1: Entry}
     */
    private function translatedPage(string $slug, string $title): array
    {
        $manager = $this->app->make(EntryManager::class);

        $en = $manager->publish($manager->create('page', [
            'title' => $title,
            'slug' => $slug,
            'locale' => 'en',
            'blocks_data' => [[
                'id' => 'sec-'.$slug, 'type' => 'section', 'settings' => [],
                'columns' => [[
                    'id' => 'col-'.$slug, 'span' => 12, 'settings' => [],
                    'blocks' => [['id' => 'blk-'.$slug, 'block' => 'heading', 'settings' => [], 'data' => ['text' => $title.' heading']]],
                ]],
            ]],
        ], $this->author->id), actorId: $this->author->id);

        $ml = $manager->publish($manager->createTranslation($en, 'ml', $this->author->id), actorId: $this->author->id);

        return [$en->refresh(), $ml->refresh()];
    }

    /** @return array{0: Entry, 1: Entry} the English and Malayalam home pages */
    private function site(): array
    {
        $home = $this->translatedPage('home', 'Home');
        $this->translatedPage('about', 'About');

        $settings = PagesSettings::get();
        $settings->home_page_id = (string) $home[0]->getKey();
        $settings->save();

        return $home;
    }

    /** Take the panel off "/", leaving the root to the page router. */
    private function pagesOwnTheRoot(): void
    {
        $routes = new RouteCollection;
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if ($route->uri() !== '/') {
                $routes->add($route);
            }
        }

        Route::setRoutes($routes);
    }

    private function entry(string $slug, string $locale): Entry
    {
        /** @var Entry */
        return Entry::type('page')->where('slug', $slug)->where('locale', $locale)->firstOrFail();
    }

    public function test_the_home_page_alternates_name_the_locale_roots(): void
    {
        [$en, $ml] = $this->site();
        $this->pagesOwnTheRoot();

        $alternates = $this->app->make(LocaleAlternates::class);

        $this->assertSame(['en' => '/', 'ml' => '/ml'], $alternates->forEntry($en));
        $this->assertSame(['en' => '/', 'ml' => '/ml'], $alternates->forEntry($ml));
        // Every other page keeps its slug.
        $this->assertSame(['en' => '/about', 'ml' => '/ml/about'], $alternates->forEntry($this->entry('about', 'ml')));
    }

    public function test_the_served_home_page_prints_root_hreflang_links(): void
    {
        $this->site();
        $this->pagesOwnTheRoot();

        $html = (string) $this->get('/ml')->assertOk()->getContent();

        $this->assertStringContainsString('hreflang="en" href="'.url('/').'"', $html);
        $this->assertStringContainsString('hreflang="ml" href="'.url('/ml').'"', $html);
        $this->assertStringNotContainsString('/home"', $html);
    }

    public function test_the_home_slug_moves_permanently_to_its_locale_root(): void
    {
        $this->site();
        $this->pagesOwnTheRoot();

        $this->get('/home')->assertStatus(301)->assertHeader('Location', url('/'));
        $this->get('/ml/home')->assertStatus(301)->assertHeader('Location', url('/ml'));
        // Campaign tags survive the move.
        $this->get('/home?utm_source=news')->assertStatus(301)->assertHeader('Location', url('/').'?utm_source=news');

        $this->get('/')->assertOk()->assertSee('Home heading');
        $this->get('/ml')->assertOk();
        $this->get('/about')->assertOk()->assertSee('About heading');
        $this->get('/ml/about')->assertOk();
    }

    public function test_with_the_root_owned_elsewhere_the_home_slug_keeps_answering(): void
    {
        [$en] = $this->site();

        $this->get('/home')->assertOk()->assertSee('Home heading');
        $this->get('/ml/home')->assertOk();

        $this->assertSame(
            ['en' => '/home', 'ml' => '/ml/home'],
            $this->app->make(LocaleAlternates::class)->forEntry($en),
        );
    }
}
