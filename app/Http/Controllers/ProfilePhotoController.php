<?php

namespace App\Http\Controllers;

use App\Enums\PhotoStatus;
use App\Enums\ProfileStatus;
use App\Http\Requests\StoreProfilePhotoRequest;
use App\Models\Profile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class ProfilePhotoController extends Controller
{
    /**
     * Send a photo to someone who may see it. Photos have no public address.
     */
    public function show(Request $request, string $photo, string $size): BinaryFileResponse
    {
        $media = Media::where('model_type', (new Profile)->getMorphClass())
            ->where('collection_name', Profile::Photos)
            ->where('uuid', $photo)
            ->firstOrFail();

        abort_unless($media->model->showsPhotoTo($request->user(), $media, $size), 404);

        return response()->file($media->getPath($size), [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function store(StoreProfilePhotoRequest $request): RedirectResponse
    {
        $profile = $request->user()->profile;
        $uuid = (string) Str::uuid();
        $isWaiting = Profile::waitingForReview()->whereKey($profile->id)->exists();

        try {
            $profile->addMediaFromRequest('photo')
                ->usingName('Profile photo')
                ->usingFileName('photo.'.$request->file('photo')->extension())
                ->withProperties(['uuid' => $uuid])
                ->withCustomProperties(['status' => PhotoStatus::Pending->value])
                ->toMediaCollection(Profile::Photos);
        } catch (Throwable $exception) {
            report($exception);

            // The original is stored before its sizes are made, so do not leave half a photo behind.
            $profile->photos()->where('uuid', $uuid)->first()?->delete();

            throw ValidationException::withMessages(['photo' => 'We could not process this photo. Please try another one.']);
        }

        if (! $isWaiting && $profile->status === ProfileStatus::Approved) {
            $profile->alertTeam();
        }

        return back();
    }

    /**
     * Make this the main photo.
     */
    public function update(Request $request, string $photo): RedirectResponse
    {
        $photos = $this->profile($request)->photos()->orderBy('order_column')->get();
        $main = $photos->firstWhere('uuid', $photo) ?? abort(404);

        Media::setNewOrder([$main->id, ...$photos->pluck('id')->reject($main->id)]);

        return back();
    }

    public function destroy(Request $request, string $photo): RedirectResponse
    {
        $this->profile($request)->photos()->where('uuid', $photo)->firstOrFail()->delete();

        return back();
    }

    private function profile(Request $request): Profile
    {
        return $request->user()->profile ?? abort(404);
    }
}
