<?php

namespace App\Http\Requests\Admin;

use App\Models\DiscountCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDiscountCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage membership plan');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => DiscountCode::clean($this->input('code'))]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[A-Z0-9-]+$/', Rule::unique('discount_codes')->ignore($this->route('code'))],
            'percent' => ['required', 'integer', 'between:1,90'],
            'is_active' => ['required', 'boolean'],
            'last_day' => ['nullable', 'date_format:Y-m-d'],
            'maximum_uses' => ['nullable', 'integer', 'between:1,1000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['code.regex' => 'Use letters, numbers and dashes only, without spaces.'];
    }
}
