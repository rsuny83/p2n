<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SaveSuccessStoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage content');
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'couple' => ['required', 'string', 'max:80'],
            'city' => ['nullable', 'string', 'max:80'],
            'story' => ['required', 'string', 'min:40', 'max:3000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=400,min_height=400,max_width=6000,max_height=6000'],
            'removes_photo' => ['boolean'],
            'is_published' => ['required', 'boolean'],
            'has_permission' => ['accepted_if:is_published,true,1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'has_permission.accepted_if' => 'A story can only be shown when the couple has agreed to it.',
            'photo.max' => 'The photo can be up to 5 MB.',
            'photo.dimensions' => 'The photo needs to be 400 to 6000 pixels wide and high.',
        ];
    }
}
