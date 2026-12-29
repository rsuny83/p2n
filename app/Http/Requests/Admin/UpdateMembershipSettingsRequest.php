<?php

namespace App\Http\Requests\Admin;

use App\Settings\MembershipSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMembershipSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage settings');
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(MembershipSettings $settings): array
    {
        $price = ['required', 'numeric', 'decimal:0,2', 'between:1,1000'];
        $opensInTest = $this->boolean('is_required') && $this->input('stripe_mode') === 'test';
        $opensLive = $this->boolean('is_required') && $this->input('stripe_mode') === 'live';
        $signingSecret = ['nullable', 'string', 'max:255', 'regex:/^whsec_[A-Za-z0-9+\/=]+$/'];

        return [
            'is_required' => ['required', 'boolean'],
            'monthly_price' => $price,
            'half_yearly_price' => $price,
            'yearly_price' => $price,
            'mosque_discount' => ['required', 'integer', 'between:0,90'],
            'free_matches' => ['required', 'integer', 'between:0,6'],
            'stripe_mode' => ['required', Rule::in(['test', 'live'])],
            'test_secret' => [Rule::requiredIf($opensInTest && blank($settings->test_secret)), 'nullable', 'string', 'max:255', 'regex:/^(sk|rk)_test_[A-Za-z0-9]+$/'],
            // Stripe cannot reach a site that is still on a developer's computer, so this stays optional for tests.
            'test_webhook_secret' => $signingSecret,
            'live_secret' => [Rule::requiredIf($opensLive && blank($settings->live_secret)), 'nullable', 'string', 'max:255', 'regex:/^(sk|rk)_live_[A-Za-z0-9]+$/'],
            'live_webhook_secret' => [Rule::requiredIf($opensLive && blank($settings->live_webhook_secret)), ...$signingSecret],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'test_secret.required' => 'Add your test key before you open payments in test mode.',
            'test_secret.regex' => 'This is not a test key. It starts with sk_test_.',
            'live_secret.required' => 'Add your live key before you open real payments.',
            'live_secret.regex' => 'This is not a live key. It starts with sk_live_.',
            'live_webhook_secret.required' => 'Add the signing secret before you open real payments. Without it, the site does not hear about renewals and failed payments.',
            '*_webhook_secret.regex' => 'This is not a signing secret. It starts with whsec_.',
        ];
    }
}
