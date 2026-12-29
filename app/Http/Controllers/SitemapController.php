<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Settings\SiteSettings;
use Illuminate\Http\Response;

/**
 * What search engines ask for first: robots.txt and the list of public pages.
 */
class SitemapController extends Controller
{
    private const array Pages = ['home', 'about', 'how-it-works', 'pricing', 'search', 'success-stories', 'faqs', 'contact', 'register'];

    public function robots(SiteSettings $site): Response
    {
        // The pages themselves say "noindex" while the site is hidden. A search engine must be able to read that.
        $lines = ['User-agent: *', 'Disallow: /join/', ...($site->allow_search_engines ? ['', 'Sitemap: '.route('sitemap')] : [])];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain');
    }

    public function sitemap(SiteSettings $site): Response
    {
        abort_unless($site->allow_search_engines, 404);

        // A legal page without its text is not worth finding.
        $written = Page::whereIn('slug', array_keys(Page::Titles))->pluck('slug')->all();

        return response()->view('sitemap', ['urls' => array_map(route(...), [...self::Pages, ...$written])])->header('Content-Type', 'application/xml');
    }
}
