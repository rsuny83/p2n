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
        $opens = $this->boolean('is_required');

        return [
            'is_required' => ['required', 'boolean'],
            'monthly_price' => $price,
            'half_yearly_price' => $price,
            'yearly_price' => $price,
            'mosque_discount' => ['required', 'integer', 'between:0,90'],
            'free_matches' => ['required', 'integer', 'between:0,6'],
            'stripe_secret' => [Rule::requiredIf($opens && blank($settings->stripe_secret)), 'nullable', 'string', 'max:255', 'regex:/^(sk|rk)_(test|live)_[A-Za-z0-9]+$/'],
            'stripe_webhook_secret' => [Rule::requiredIf($opens && blank($settings->stripe_webhook_secret)), 'nullable', 'string', 'max:255', 'regex:/^whsec_[A-Za-z0-9+\/=]+$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'stripe_secret.required' => 'Add your Stripe secret key before you open payments.',
            'stripe_secret.regex' => 'This is not a secret key. It starts with sk_live_ or sk_test_.',
            'stripe_webhook_secret.required' => 'Add the signing secret before you open payments. Without it, memberships do not open after paying.',
            'stripe_webhook_secret.regex' => 'This is not a signing secret. It starts with whsec_.',
        ];
    }
}
