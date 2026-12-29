<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'gender' => ['required', Rule::in(array_keys(config('profile.options.gender')))],
            'date_of_birth' => [
                'bail',
                'required',
                'string',
                'date_format:Y-m-d',
                'before_or_equal:'.today()->subYears(config('profile.minimum_age'))->toDateString(),
                'after:'.today()->subYears(config('profile.maximum_age') + 1)->toDateString(),
            ],
            'city' => ['required', 'string', 'max:60', 'regex:/^[\pL\s\'.()-]+$/u'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'confirmed', Password::defaults()],
            'consent' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'gender.required' => 'Please choose one.',
            'date_of_birth.required' => 'Please choose the day, month and year.',
            'date_of_birth.before_or_equal' => 'You must be 18 or over to join.',
            'date_of_birth.*' => 'Please check your date of birth.',
            'city.required' => 'Please choose the town or city you live in.',
            'city.regex' => 'Please use letters only.',
            'consent.accepted' => 'Please agree before you create your account.',
        ];
    }
}
