<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactRequest extends FormRequest
{
    /**
     * @var array<string, string>
     */
    public const array Topics = [
        'question' => 'General question',
        'safety' => 'Safety or a report',
        'mosque' => 'Mosque partnership',
        'feedback' => 'Feedback',
        'story' => 'Share our story',
    ];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'topic' => ['nullable', 'string', Rule::in(array_keys(self::Topics))],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ];
    }
}
