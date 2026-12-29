<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateBrandSettingsRequest;
use App\Settings\BrandSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class BrandSettingsController extends Controller
{
    private const array Images = ['logo', 'favicon', 'hero_image', 'share_image'];

    public function edit(BrandSettings $brand): Response
    {
        return Inertia::render('Admin/BrandSettings', [
            'settings' => Arr::except($brand->toArray(), [...self::Images, 'banner_photos']),
            'images' => [
                'logo' => $brand->logoUrl(),
                'favicon' => $brand->faviconUrl(),
                'hero_image' => $brand->heroImageUrl(),
                'share_image' => $brand->shareImageUrl(),
            ],
            'bannerPhotos' => array_map(fn (string $photo): array => ['name' => $photo, 'url' => asset("uploads/{$photo}")], $brand->banner_photos),
            'maximumBannerPhotos' => config('brand.maximum_banner_photos'),
            'customImages' => array_values(array_filter(self::Images, fn (string $image): bool => $brand->{$image} !== null)),
            'statIcons' => config('brand.stat_icons'),
            'fonts' => array_keys(config('brand.fonts')),
            'status' => session('status'),
        ]);
    }

    public function update(UpdateBrandSettingsRequest $request, BrandSettings $brand): HttpResponse
    {
        $brand->fill(Arr::except($request->validated(), [...self::Images, 'remove', 'stats', 'new_banner_photos', 'removed_banner_photos']));

        if ($request->has('stats')) {
            $brand->stats = array_values(array_filter($request->validated('stats'), fn (array $stat): bool => filled($stat['value'] ?? null)));
        }

        $replacedFiles = [];

        foreach (self::Images as $image) {
            $upload = $request->file($image);

            if ($upload || in_array($image, $request->validated('remove', []), true)) {
                $replacedFiles[] = $brand->{$image};
                $brand->{$image} = $upload?->store('brand', 'uploads') ?: null;
            }
        }

        $removedPhotos = array_intersect($brand->banner_photos, $request->validated('removed_banner_photos', []));
        $replacedFiles = [...$replacedFiles, ...$removedPhotos];
        $brand->banner_photos = [
            ...array_values(array_diff($brand->banner_photos, $removedPhotos)),
            ...array_map(fn (UploadedFile $photo): string => $photo->store('brand', 'uploads'), $request->file('new_banner_photos', [])),
        ];

        $brand->save();

        Storage::disk('uploads')->delete(array_filter($replacedFiles));

        session()->flash('status', 'Brand settings saved.');

        // The colours and fonts live in the page head, so the whole page loads again.
        return Inertia::location(route('admin.brand-settings.edit'));
    }
}
