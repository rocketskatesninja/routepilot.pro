<?php

declare(strict_types=1);

namespace App\Mail;

use App\Support\EmailBrand;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Emailed to a company's admins when someone writes to them: a customer's
 * request or message, or a new website lead. It comes from RoutePilot itself
 * (not the company's own mail server), so it arrives even when that server is
 * down. Queued by SendEmailForNotification, which adds the link.
 */
class OfficeNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    /** Opens what the email is about, marking the notification read on the way. */
    public string $openUrl = '';

    /** @param  array<string, string|null>  $facts  label => value; empty ones are left out */
    public function __construct(
        public string $headline,
        public string $senderName,
        public ?string $senderEmail,
        public ?string $message,
        public array $facts,
        public string $button,
    ) {
        $this->facts = array_filter($facts, fn (?string $value): bool => $value !== null && $value !== '');
    }

    public function envelope(): Envelope
    {
        // Pressing Reply writes to the person, not to RoutePilot.
        $reply = filter_var($this->senderEmail, FILTER_VALIDATE_EMAIL) !== false ? [new Address((string) $this->senderEmail, $this->senderName)] : [];

        return new Envelope(subject: $this->headline, replyTo: $reply);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.office-notification', with: [
            'brand' => EmailBrand::for(null),
            'text' => $this->message, // Laravel keeps $message in a mail view for itself
        ]);
    }
}
