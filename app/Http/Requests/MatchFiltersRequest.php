<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The search filters. Members can also save them as what they look for.
 */
class MatchFiltersRequest extends FormRequest
{
    /**
     * Questions where members tick one or more answers.
     */
    public const array Choices = ['marital_status', 'children', 'religious_practice', 'education', 'ethnicity', 'relocate'];

    protected $redirectRoute = 'members.index';

    public function authorize(): bool
    {
        return $this->user()->profile !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_numeric($this->age_from) && is_numeric($this->age_to) && $this->age_from > $this->age_to) {
            $this->merge(['age_from' => $this->age_to, 'age_to' => $this->age_from]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $age = ['nullable', 'integer', 'between:'.config('profile.minimum_age').','.config('profile.maximum_age')];
        $rules = [
            'age_from' => $age,
            'age_to' => $age,
            'location' => ['nullable', 'string', 'max:60'],
            'keyword' => ['nullable', 'string', 'max:60'],
            'sort' => ['nullable', Rule::in(['newest'])],
        ];

        foreach (self::Choices as $question) {
            $rules[$question] = ['nullable', 'array', 'list'];
            $rules["{$question}.*"] = ['distinct', Rule::in(array_keys(config("profile.options.{$question}")))];
        }

        return $rules;
    }

    /**
     * The chosen filters only. The widest possible age limits are the same as no limits.
     *
     * @return array<string, int|string|list<string>>
     */
    public function filters(): array
    {
        $filters = array_filter($this->safe()->except('sort'), filled(...));

        foreach (['age_from' => 'minimum_age', 'age_to' => 'maximum_age'] as $limit => $widest) {
            if (isset($filters[$limit])) {
                $filters[$limit] = (int) $filters[$limit];

                if ($filters[$limit] === config("profile.{$widest}")) {
                    unset($filters[$limit]);
                }
            }
        }

        return $filters;
    }
}
