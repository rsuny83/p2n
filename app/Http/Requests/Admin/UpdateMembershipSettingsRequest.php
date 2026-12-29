<?php

namespace App\Http\Requests\Admin;

use App\Enums\MembershipPlan;
use App\Settings\MembershipSettings;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateMembershipSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage settings');
    }

    /**
     * Lists are typed as lines of text.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'free_features' => $this->lines($this->input('free_features')),
            'full_features' => $this->lines($this->input('full_features')),
            'plans' => array_map(
                fn (mixed $plan): mixed => is_array($plan) ? [...$plan, 'features' => $this->lines($plan['features'] ?? null)] : $plan,
                Arr::wrap($this->input('plans')),
            ),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(MembershipSettings $settings): array
    {
        $price = ['required', 'numeric', 'decimal:0,2', 'between:1,1000'];
        $opensInTest = $this->boolean('is_required') && $this->input('stripe_mode') === 'test';
        $opensLive = $this->boolean('is_required') && $this->input('stripe_mode') === 'live';
        $signingSecret = ['nullable', 'string', 'max:255', 'regex:/^whsec_[A-Za-z0-9+\/=]+$/'];

        $plans = array_column(MembershipPlan::cases(), 'value');
        $oneLine = ['required', 'string', 'max:90'];

        return [
            'is_required' => ['required', 'boolean'],
            'plans' => ['required', 'array:'.implode(',', $plans), 'size:'.count($plans)],
            'plans.*' => ['array:name,tagline,badge,features,is_shown'],
            'plans.*.name' => ['required', 'string', 'max:30'],
            'plans.*.tagline' => ['present', 'nullable', 'string', 'max:90'],
            'plans.*.badge' => ['present', 'nullable', 'string', 'max:24'],
            'plans.*.features' => ['array', 'max:8'],
            'plans.*.features.*' => $oneLine,
            'plans.*.is_shown' => ['required', 'boolean'],
            'highlighted_plan' => ['required', Rule::in([...$plans, 'none'])],
            'page_title' => ['required', 'string', 'max:70'],
            'page_intro' => ['nullable', 'string', 'max:160'],
            'page_note' => ['nullable', 'string', 'max:600'],
            'guest_button' => ['required', 'string', 'max:30'],
            'free_features' => ['required', 'array', 'max:10'],
            'free_features.*' => $oneLine,
            'full_features' => ['required', 'array', 'max:10'],
            'full_features.*' => $oneLine,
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
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isEmpty() && ! in_array(true, array_map(boolval(...), array_column($this->input('plans'), 'is_shown')), true)) {
                $validator->errors()->add('plans', 'Show at least one package.');
            }
        }];
    }

    /**
     * Texts that may stay empty are saved as empty, not as missing.
     */
    protected function passedValidation(): void
    {
        $this->validator->setData([
            ...$this->validator->getData(),
            'page_intro' => (string) $this->input('page_intro'),
            'page_note' => (string) $this->input('page_note'),
            'plans' => array_map(fn (array $plan): array => [
                ...$plan,
                'tagline' => (string) $plan['tagline'],
                'badge' => (string) $plan['badge'],
                'is_shown' => (bool) $plan['is_shown'],
            ], $this->input('plans')),
        ]);
    }

    /**
     * @return list<string>
     */
    private function lines(mixed $text): array
    {
        return is_string($text) ? array_values(array_filter(array_map(trim(...), preg_split('/\R/', $text)), filled(...))) : [];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'plans.*.name.required' => 'Give this package a name.',
            'plans.*.features.max' => 'Use at most 8 lines, so that the packages stay easy to compare.',
            'plans.*.features.*.max' => 'One line may have at most 90 letters.',
            '*_features.required' => 'Write at least one line.',
            '*_features.max' => 'Use at most 10 lines.',
            '*_features.*.max' => 'One line may have at most 90 letters.',
            'test_secret.required' => 'Add your test key before you open payments in test mode.',
            'test_secret.regex' => 'This is not a test key. It starts with sk_test_.',
            'live_secret.required' => 'Add your live key before you open real payments.',
            'live_secret.regex' => 'This is not a live key. It starts with sk_live_.',
            'live_webhook_secret.required' => 'Add the signing secret before you open real payments. Without it, the site does not hear about renewals and failed payments.',
            '*_webhook_secret.regex' => 'This is not a signing secret. It starts with whsec_.',
        ];
    }
}
