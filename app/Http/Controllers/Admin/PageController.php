<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\SuccessStory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The texts of the public site that the team writes: legal pages and success stories.
 */
class PageController extends Controller
{
    public function index(): Response
    {
        $pages = Page::all()->keyBy('slug');

        return Inertia::render('Admin/Content/Index', [
            'pages' => collect(Page::Titles)->map(fn (string $title, string $slug): array => [
                'slug' => $slug,
                'title' => $title,
                'updatedAt' => $pages->get($slug)?->updated_at,
                'words' => str_word_count($pages->get($slug)?->body ?? ''),
            ])->values(),
            'stories' => SuccessStory::latest('id')->get()->map(fn (SuccessStory $story): array => [
                ...$story->only('id', 'couple', 'city', 'story', 'is_published'),
                'photoUrl' => $story->photoUrl(),
            ]),
            'status' => session('status'),
        ]);
    }

    public function edit(string $page): Response
    {
        return Inertia::render('Admin/Content/Edit', [
            'page' => ['slug' => $page, 'title' => Page::Titles[$page], 'body' => Page::firstWhere('slug', $page)?->body ?? ''],
        ]);
    }

    /**
     * An empty text takes the page back to "being prepared".
     */
    public function update(Request $request, string $page): RedirectResponse
    {
        $body = trim($request->validate(['body' => ['nullable', 'string', 'max:200000']])['body'] ?? '');

        $body === ''
            ? Page::where('slug', $page)->delete()
            : Page::updateOrCreate(['slug' => $page], ['body' => $body]);

        $title = Page::Titles[$page];

        return to_route('admin.content.index')->with('status', $body === '' ? "{$title} is empty again." : "{$title} is online.");
    }
}
