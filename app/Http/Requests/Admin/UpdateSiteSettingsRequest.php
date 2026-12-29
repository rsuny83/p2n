<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteSettingsRequest extends FormRequest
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
        $factors = implode(',', array_keys(config('profile.match_factors')));

        return [
            'require_email_verification' => ['required', 'boolean'],
            'allow_search_engines' => ['required', 'boolean'],
            'require_identity_check' => ['required', 'boolean'],
            'maximum_photos' => ['required', 'integer', 'between:1,10'],
            'interests_per_day' => ['required', 'integer', 'between:1,100'],
            'email_interests' => ['required', 'boolean'],
            'email_messages' => ['required', 'boolean'],
            'email_team' => ['required', 'boolean'],
            'minimum_match_score' => ['required', 'integer', 'between:0,100'],
            'match_weights' => ['required', "array:{$factors}", "required_array_keys:{$factors}", function (string $attribute, mixed $weights, Closure $fail): void {
                if (is_array($weights) && array_sum(array_filter($weights, is_numeric(...))) <= 0) {
                    $fail('At least one thing must count.');
                }
            }],
            'match_weights.*' => ['required', 'integer', 'between:0,10'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        $settings = $this->validated();
        $settings['match_weights'] = array_map(intval(...), $settings['match_weights']);

        return $settings;
    }
}
