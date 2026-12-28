<?php

namespace App\Http\Requests\Admin;

use App\Enums\PhotoStatus;
use App\Enums\ProfileStatus;
use App\Models\Profile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ReviewProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->profile()->status !== ProfileStatus::Draft
            && ($this->user()->can('moderate photos') || blank($this->input('photos')));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $choices = [ProfileStatus::Approved->value, ProfileStatus::Rejected->value];
        $isRejecting = $this->input('decision') === ProfileStatus::Rejected->value
            || in_array(PhotoStatus::Rejected->value, (array) $this->input('photos'), true);

        return [
            'version' => ['required', 'integer'],
            'decision' => [Rule::requiredIf($this->profile()->status === ProfileStatus::Pending), 'nullable', Rule::in($choices)],
            'photos' => ['array:'.$this->profile()->photos()->pluck('uuid')->implode(',')],
            'photos.*' => ['required', Rule::in($choices)],
            'reason' => [Rule::requiredIf($isRejecting), 'nullable', 'string', 'min:10', 'max:500'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ((int) $this->input('version') !== $this->profile()->updated_at->getTimestamp()) {
                    $validator->errors()->add('decision', 'The member changed this profile while you were reading. Reload the page and look again.');
                } elseif (blank($this->input('decision')) && blank($this->input('photos'))) {
                    $validator->errors()->add('decision', 'Choose a decision first.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Choose a decision first.',
            'reason.required' => 'Tell the member what needs to change.',
            'reason.min' => 'Please write a full sentence, so the member knows what to do.',
        ];
    }

    private function profile(): Profile
    {
        return $this->route('profile');
    }
}
