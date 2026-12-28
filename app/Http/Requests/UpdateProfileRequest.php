<?php

namespace App\Http\Requests;

use App\Models\Profile;
use Illuminate\Support\Arr;

/**
 * Every answer of a finished profile at once.
 */
class UpdateProfileRequest extends UpdateProfileStepRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return array_merge(
            Arr::only((new RegisterRequest)->rules(), ['date_of_birth', 'city']),
            ...array_map($this->rulesFor(...), array_keys(Profile::Steps)),
        );
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...(new RegisterRequest)->messages(), ...parent::messages()];
    }
}
