<?php

namespace App\Http\Requests\Admin;

use App\Rules\ReadableAgainst;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLeafletSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage settings');
    }

    /**
     * Empty lines of the list are left out.
     */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('points'))) {
            $this->merge(['points' => array_values(array_filter($this->input('points'), 'filled'))]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $color = ['required', 'hex_color', 'size:7'];

        return [
            'color_primary' => [...$color, new ReadableAgainst($this->input('color_surface'), 'background')],
            'color_accent' => $color,
            'color_surface' => $color,
            'intro' => ['required', 'string', 'max:80'],
            'question' => ['required', 'string', 'max:90'],
            'points' => ['required', 'array', 'max:6'],
            'points.*' => ['string', 'max:45'],
            'for_parents' => ['nullable', 'string', 'max:170'],
            'offer' => ['required', 'string', 'max:50'],
            'web_address' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9.-]+\.[a-z]{2,}$/i'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'points.required' => 'Write at least one line.',
            'points.*.max' => 'Each line can be up to 45 characters.',
            'web_address.regex' => 'Write only the address, for example www.example.co.uk.',
        ];
    }
}
