<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\User;
use App\Notifications\InAppNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Mail;

/**
 * The in-app notifications that have an email (see InAppNotification::email)
 * also go to their user's inbox. Like SendPushForNotification, it follows the
 * saved copy, so a type they turned off isn't emailed either. Only to a
 * verified address: anyone can sign up with an address that isn't theirs.
 */
class SendEmailForNotification
{
    public function handle(NotificationSent $event): void
    {
        $user = $event->notifiable;
        $saved = $event->response;
        if ($event->channel !== 'database' || ! $user instanceof User || ! $saved instanceof DatabaseNotification
            || ! $event->notification instanceof InAppNotification || ! $user->hasVerifiedEmail()) {
            return;
        }

        $mail = $event->notification->email();
        if ($mail !== null) {
            // APP_URL, not this request's host: a lead can come in on a company's own domain.
            $mail->openUrl = rtrim((string) config('app.url'), '/').'/notifications/'.$saved->id.'/open';
            Mail::to($user->email)->queue($mail);
        }
    }
}
