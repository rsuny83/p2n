<?php

namespace App\Http\Requests\Admin;

use App\Enums\IdentityStatus;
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
        return ! in_array($this->profile()->status, [ProfileStatus::Draft, ProfileStatus::Suspended], true)
            && ($this->user()->can('moderate photos') || blank($this->input('photos')));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $check = $this->profile()->identityCheck;
        $mayCheckIdentity = $check?->status === IdentityStatus::Waiting && $this->user()->can('verify members');
        $choices = [ProfileStatus::Approved->value, ProfileStatus::Rejected->value];
        $isRejecting = $this->input('decision') === ProfileStatus::Rejected->value
            || $this->input('identity') === IdentityStatus::Rejected->value
            || in_array(PhotoStatus::Rejected->value, (array) $this->input('photos'), true);

        return [
            'version' => ['required', 'integer'],
            'decision' => [Rule::requiredIf($this->profile()->status === ProfileStatus::Pending && blank($this->input('identity'))), 'nullable', Rule::in($choices)],
            // Every decision also settles the identity check, so that no picture is kept longer than needed.
            'identity' => [Rule::requiredIf($mayCheckIdentity && filled($this->input('decision'))), Rule::prohibitedIf(! $mayCheckIdentity), 'nullable', Rule::in([IdentityStatus::Accepted->value, IdentityStatus::Rejected->value])],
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
                if ($validator->errors()->has('version')) {
                    return;
                }

                if ((int) $this->input('version') !== $this->profile()->updated_at->getTimestamp()) {
                    $validator->errors()->add('decision', 'The member changed this profile while you were reading. Reload the page and look again.');
                } elseif (blank($this->input('decision')) && blank($this->input('photos')) && blank($this->input('identity'))) {
                    $validator->errors()->add('decision', 'Choose a decision first.');
                } elseif ($this->input('decision') === ProfileStatus::Approved->value && $this->input('identity') !== IdentityStatus::Accepted->value && $this->profile()->needsIdentityCheck()) {
                    $validator->errors()->add('identity', $this->profile()->identityCheck?->status === IdentityStatus::Waiting
                        ? 'Accept the identity check before you approve this profile.'
                        : 'This member has not shown who they are yet. You can approve after that.');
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
            'identity.required' => 'Decide about the identity check too. The picture is deleted after that.',
            'reason.required' => 'Tell the member what needs to change.',
            'reason.min' => 'Please write a full sentence, so the member knows what to do.',
        ];
    }

    private function profile(): Profile
    {
        return $this->route('profile');
    }
}
