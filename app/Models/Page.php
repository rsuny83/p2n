<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * The text of a page that the team writes itself. The rest of the page, like its title, is in the view.
 */
#[Fillable(['slug', 'body'])]
class Page extends Model
{
    /**
     * Slug, which is also the route name => title.
     *
     * @var array<string, string>
     */
    public const array Titles = [
        'terms' => 'Terms and Conditions',
        'privacy' => 'Privacy Policy',
    ];

    /**
     * The text with its headings and lists. Any HTML in it is left out, so nothing can be smuggled into the page.
     */
    public function html(): HtmlString
    {
        return new HtmlString(Str::markdown($this->body, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br>\n"],
        ]));
    }
}
