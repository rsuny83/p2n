<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMailSettingsRequest;
use App\Settings\MailSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class MailSettingsController extends Controller
{
    public function edit(MailSettings $mail): Response
    {
        return Inertia::render('Admin/MailSettings', [
            'settings' => Arr::except($mail->toArray(), 'password'),
            'hasPassword' => filled($mail->password),
            'ports' => UpdateMailSettingsRequest::Ports,
            'status' => session('status'),
        ]);
    }

    public function update(UpdateMailSettingsRequest $request, MailSettings $mail): RedirectResponse
    {
        $mail->fill($request->safe()->except('password'));

        if (blank($mail->host) || blank($mail->username)) {
            $mail->password = null;
        } elseif (filled($request->validated('password'))) {
            $mail->password = $request->validated('password');
        }

        $mail->save();

        return back()->with('status', filled($mail->host) ? 'Email settings saved. Send a test email to check them.' : 'Saved. There is no mail server yet, so add one to send emails.');
    }

    /**
     * Send a test email with the saved settings and show the server's answer when it fails.
     */
    public function test(Request $request, MailSettings $mail): RedirectResponse
    {
        $recipient = $request->validate(['test_address' => ['required', 'string', 'email', 'max:255']])['test_address'];

        if (blank($mail->host)) {
            throw ValidationException::withMessages(['test_address' => 'Save your mail server first.']);
        }

        try {
            Mail::raw(
                'This is a test email from '.config('app.name').'. Your email settings work.',
                fn (Message $message): Message => $message->to($recipient)->subject('Test email from '.config('app.name')),
            );
        } catch (TransportExceptionInterface $exception) {
            throw ValidationException::withMessages(['test_address' => 'The email was not sent. The mail server said: '.$exception->getMessage()]);
        }

        return back()->with('status', "Test email sent to {$recipient}. Check the spam folder too.");
    }
}
