<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Mail\ContactMessage;
use App\Settings\BrandSettings;
use App\Settings\MailSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function store(ContactRequest $request, MailSettings $mail, BrandSettings $brand): RedirectResponse
    {
        Mail::to($mail->contact_recipient ?? $brand->contact_email ?? config('mail.contact_address'))->send(new ContactMessage(
            $request->validated('name'),
            $request->validated('email'),
            $request->validated('message'),
            ContactRequest::Topics[$request->validated('topic') ?? 'question'],
        ));

        return back()->with('status', 'Thank you. Your message has been sent.');
    }
}
