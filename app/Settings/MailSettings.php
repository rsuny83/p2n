<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * The mail account of the site. While no server is set, the values from .env apply.
 */
class MailSettings extends Settings
{
    public ?string $host;

    public int $port;

    public ?string $username;

    public ?string $password;

    public ?string $from_address;

    public ?string $from_name;

    /**
     * Where messages from the contact form go.
     */
    public ?string $contact_recipient;

    public static function group(): string
    {
        return 'mail';
    }

    /**
     * @return list<string>
     */
    public static function encrypted(): array
    {
        return ['password'];
    }

    /**
     * Use this account for every email from now on.
     */
    public function apply(): void
    {
        if (blank($this->host)) {
            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => [
                ...config('mail.mailers.smtp'),
                'scheme' => $this->port === 465 ? 'smtps' : 'smtp',
                'url' => null,
                'host' => $this->host,
                'port' => $this->port,
                'username' => $this->username,
                'password' => $this->password,
                // Never send the password over an open connection on the standard port.
                'require_tls' => $this->port === 587,
                'timeout' => 15,
            ],
            'mail.from' => ['address' => $this->from_address, 'name' => $this->from_name],
        ]);
    }
}
