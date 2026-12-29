<?php

namespace App\Http\Requests\Admin;

use App\Rules\ReadableAgainst;
use App\Settings\BrandSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBrandSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage settings');
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $color = ['required', 'hex_color', 'size:7'];
        $readable = [
            new ReadableAgainst($this->input('color_surface'), 'page background'),
            new ReadableAgainst($this->input('color_panel'), 'card'),
        ];
        $font = ['required', 'string', Rule::in(array_keys(config('brand.fonts')))];
        $keptPhotos = array_diff(app(BrandSettings::class)->banner_photos, (array) $this->input('removed_banner_photos', []));
        $link = ['nullable', 'string', 'url:https', 'max:255'];

        return [
            'site_name' => ['required', 'string', 'max:60'],
            'tagline' => ['required', 'string', 'max:120'],
            'color_primary' => [...$color, ...$readable],
            'color_accent' => [...$color, new ReadableAgainst($this->input('color_primary'), 'primary', 3)],
            'color_surface' => $color,
            'color_panel' => $color,
            'color_ink' => [...$color, ...$readable],
            'color_danger' => [...$color, new ReadableAgainst($this->input('color_panel'), 'card')],
            'font_heading' => $font,
            'font_body' => $font,
            'font_size' => ['required', 'integer', 'between:14,20'],
            'contact_email' => ['nullable', 'string', 'email', 'max:255'],
            'facebook_url' => $link,
            'instagram_url' => $link,
            'youtube_url' => $link,
            'tiktok_url' => $link,
            'x_url' => $link,
            'whatsapp_url' => $link,
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ()-]{6,24}$/'],
            'address' => ['nullable', 'string', 'max:200'],
            'top_bar_text' => ['nullable', 'string', 'max:80'],
            'footer_text' => ['nullable', 'string', 'max:200'],
            'stats' => ['array', 'max:4'],
            'stats.*' => ['array:icon,value,label'],
            'stats.*.icon' => ['nullable', 'required_with:stats.*.value', 'string', Rule::in(array_keys(config('brand.stat_icons')))],
            'stats.*.value' => ['nullable', 'required_with:stats.*.label', 'string', 'max:12'],
            'stats.*.label' => ['nullable', 'required_with:stats.*.value', 'string', 'max:40'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024', 'dimensions:max_width=2000,max_height=2000'],
            'favicon' => ['nullable', 'image', 'mimes:png', 'max:256', 'dimensions:ratio=1,max_width=512'],
            'hero_image' => ['nullable', 'image', 'mimes:jpg,jpeg,webp,png', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
            'share_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:1024', 'dimensions:min_width=600,min_height=315,max_width=2400,max_height=1260'],
            'show_banner_photos' => ['boolean'],
            'removed_banner_photos' => ['array'],
            'removed_banner_photos.*' => ['string'],
            'new_banner_photos' => ['array', 'max:'.max(0, config('brand.maximum_banner_photos') - count($keptPhotos))],
            'new_banner_photos.*' => ['image', 'mimes:jpg,jpeg,webp,png', 'max:2048', 'dimensions:min_width=1000,max_width=5000,max_height=5000'],
            'remove' => ['array'],
            'remove.*' => ['string', Rule::in(['logo', 'favicon', 'hero_image', 'share_image'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'new_banner_photos.max' => 'The banner can have up to '.config('brand.maximum_banner_photos').' photos. Remove one first.',
            'new_banner_photos.*.max' => 'Each photo can be up to 2 MB.',
            'new_banner_photos.*.dimensions' => 'Each photo needs to be 1000 to 5000 pixels wide.',
            'phone.regex' => 'Use only digits, spaces, brackets, dashes and a leading plus.',
            'stats.*.icon.required_with' => 'Choose an icon for this number.',
            'stats.*.value.required_with' => 'Add a number for this label, or clear both.',
            'stats.*.label.required_with' => 'Add a label for this number, or clear both.',
        ];
    }
}
