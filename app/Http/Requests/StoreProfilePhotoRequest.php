<?php

namespace App\Http\Requests;

use App\Settings\SiteSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreProfilePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->profile !== null;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:min_width=400,min_height=400,max_width=6000,max_height=6000'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $limit = app(SiteSettings::class)->maximum_photos;

                if ($this->user()->profile->photos()->count() >= $limit) {
                    $validator->errors()->add('photo', "You can add up to {$limit} photos. Remove one first.");
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.uploaded' => 'This photo could not be uploaded. Please try a smaller one.',
            'photo.max' => 'This photo is too large. Please choose one under 8 MB.',
            'photo.dimensions' => 'This photo is too small to look clear. Please choose one of at least 400 by 400 pixels.',
            'photo.*' => 'Please choose a JPG, PNG or WebP photo.',
        ];
    }
}
