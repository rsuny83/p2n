<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\RegisterRequest;
use App\Http\Requests\UpdateProfileStepRequest;
use App\Models\MosquePartner;
use App\Models\Profile;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * A filled-in paper form. What somebody left open there, they can answer online later.
 */
class StorePaperRegistrationRequest extends UpdateProfileStepRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage mosque partners');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $answers = array_merge(...array_map($this->rulesFor(...), array_keys(Profile::Steps)));

        return [
            ...Arr::except((new RegisterRequest)->rules(), ['password']),
            'mosque_partner_id' => ['nullable', 'integer', Rule::exists(MosquePartner::class, 'id')],
            ...array_map(fn (array $rules): array => ['nullable', ...array_diff_key($rules, [0 => true])], $answers),
        ];
    }

    protected function gender(): string
    {
        return $this->input('gender') === 'male' ? 'male' : 'female';
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...(new RegisterRequest)->messages(),
            ...parent::messages(),
            'email.unique' => 'Somebody already has an account with this email address.',
            'date_of_birth.before_or_equal' => 'This person must be 18 or over to join.',
            'date_of_birth.*' => 'Please check the date of birth.',
            'consent.accepted' => 'Only enter forms that the person signed.',
        ];
    }
}
