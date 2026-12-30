<?php

namespace App\Http\Requests;

use App\Models\Profile;
use App\Rules\NoContactDetails;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->profile !== null;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return $this->rulesFor($this->route('step'));
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function rulesFor(string $step): array
    {
        $choice = fn (string $question): array => ['required', 'string', Rule::in(array_keys(config("profile.options.{$question}")))];
        $optionalChoice = fn (string $question): array => ['nullable', ...array_slice($choice($question), 1)];
        $text = ['required', 'string', 'min:50', 'max:1000', new NoContactDetails];

        return match ($step) {
            'background' => [
                'marital_status' => $choice('marital_status'),
                'children' => $choice('children'),
                'ethnicity' => $choice('ethnicity'),
                'height_cm' => ['required', 'integer', Rule::in(array_keys(Profile::heightOptions()))],
                'education' => $choice('education'),
                'occupation' => ['required', 'string', 'max:80', new NoContactDetails],
                'residency' => $optionalChoice('residency'),
            ],
            'faith' => [
                'religious_practice' => $choice('religious_practice'),
                'prayer' => $choice('prayer'),
                'maslak' => $optionalChoice('maslak'),
                'hijab_or_beard' => $choice("hijab_or_beard.{$this->gender()}"),
                'smoking' => $choice('smoking'),
                'relocate' => $choice('relocate'),
            ],
            'plans' => array_map($optionalChoice, array_combine(Profile::marriageQuestions(), Profile::marriageQuestions())),
            'photos' => [
                'photo_privacy' => $choice('photo_privacy'),
            ],
            'words' => [
                'about_me' => $text,
                'looking_for' => $text,
            ],
        };
    }

    protected function gender(): string
    {
        return $this->user()->profile->gender;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'Please answer this one.',
            'min' => 'Please write a little more, at least :min characters.',
        ];
    }
}
