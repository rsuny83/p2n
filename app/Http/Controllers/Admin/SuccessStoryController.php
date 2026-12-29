<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveSuccessStoryRequest;
use App\Models\SuccessStory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Image;

class SuccessStoryController extends Controller
{
    public function store(SaveSuccessStoryRequest $request): RedirectResponse
    {
        return $this->save($request, new SuccessStory);
    }

    public function update(SaveSuccessStoryRequest $request, SuccessStory $story): RedirectResponse
    {
        return $this->save($request, $story);
    }

    public function destroy(SuccessStory $story): RedirectResponse
    {
        $story->delete();

        return back()->with('status', 'The story is deleted.');
    }

    private function save(SaveSuccessStoryRequest $request, SuccessStory $story): RedirectResponse
    {
        $oldPhoto = $story->photo;
        $story->fill($request->safe()->only('couple', 'city', 'story', 'is_published'));

        if ($request->hasFile('photo')) {
            $story->photo = $this->storePhoto($request);
        } elseif ($request->boolean('removes_photo')) {
            $story->photo = null;
        }

        $story->save();

        if ($oldPhoto !== null && $oldPhoto !== $story->photo) {
            Storage::disk('uploads')->delete($oldPhoto);
        }

        return back()->with('status', $story->is_published ? 'Saved. The story is on the website.' : 'Saved as a draft.');
    }

    /**
     * Saved as a new picture, which also leaves out where and when the photo was taken.
     */
    private function storePhoto(SaveSuccessStoryRequest $request): string
    {
        $disk = Storage::disk('uploads');
        $disk->makeDirectory('stories');
        $path = 'stories/'.Str::random(40).'.jpg';

        Image::load($request->file('photo')->getRealPath())->fit(Fit::Max, 1000, 1300)->save($disk->path($path));

        return $path;
    }
}
