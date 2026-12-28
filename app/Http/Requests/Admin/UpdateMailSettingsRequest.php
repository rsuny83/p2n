<?php

namespace App\Http\Requests\Admin;

use App\Settings\MailSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMailSettingsRequest extends FormRequest
{
    /**
     * The ports mail providers use for sending: port => name.
     *
     * @var array<int, string>
     */
    public const array Ports = [
        465 => '465, SSL (most hosting)',
        587 => '587, TLS',
        2525 => '2525, testing services',
    ];

    public function authorize(): bool
    {
        return $this->user()->can('manage settings');
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(MailSettings $mail): array
    {
        // A saved password is only kept for the account it belongs to.
        $needsPassword = filled($this->input('username'))
            && (blank($mail->password) || $this->input('host') !== $mail->host || $this->input('username') !== $mail->username);

        return [
            'host' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/i'],
            'port' => ['required', 'integer', Rule::in(array_keys(self::Ports))],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => [Rule::requiredIf($needsPassword), 'nullable', 'string', 'max:255'],
            'from_address' => ['nullable', 'required_with:host', 'string', 'email', 'max:255'],
            'from_name' => ['nullable', 'required_with:host', 'string', 'max:60', 'not_regex:/[\r\n]/'],
            'contact_recipient' => ['nullable', 'string', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'host.regex' => 'Write only the server name, for example mail.example.com.',
            'password.required' => 'Enter the password of this email account.',
            'from_address.required_with' => 'Add the address your emails are sent from.',
            'from_name.required_with' => 'Add the name people see as the sender.',
        ];
    }
}
