<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Settings\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SearchEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_site_stays_out_of_google_until_it_is_switched_on(): void
    {
        $this->get(route('home'))->assertSee('<meta name="robots" content="noindex">', false);
        $this->get('/sitemap.xml')->assertNotFound();
        $this->get('/robots.txt')->assertOk()->assertDontSee('Sitemap');
    }

    public function test_every_page_in_the_sitemap_opens_and_may_be_listed(): void
    {
        app(SiteSettings::class)->fill(['allow_search_engines' => true])->save();
        Page::create(['slug' => 'terms', 'body' => 'Our terms.']);

        $this->get('/robots.txt')->assertSee('Sitemap: '.route('sitemap'));
        $sitemap = simplexml_load_string($this->get('/sitemap.xml')->assertHeader('Content-Type', 'application/xml')->getContent());
        $urls = array_map(fn (\SimpleXMLElement $url): string => (string) $url->loc, iterator_to_array($sitemap->url, false));

        $this->assertContains(route('terms'), $urls);
        $this->assertNotContains(route('privacy'), $urls);

        foreach ($urls as $url) {
            $this->get($url)->assertOk()->assertDontSee('noindex');
        }
    }

    public function test_errors_have_a_page_in_our_own_look(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('We cannot find this page')->assertSee('noindex');

        config(['app.debug' => false]);
        Route::get('/broken', fn () => throw new \RuntimeException('secret detail'));
        $this->get('/broken')->assertServerError()->assertSee('Something went wrong on our side')->assertDontSee('secret detail');
    }
}
