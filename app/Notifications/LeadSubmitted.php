<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Mail\OfficeNotificationMail;
use App\Models\Lead;

/**
 * In-app notification and email to tenant admins when a new public-site lead arrives.
 */
class LeadSubmitted extends InAppNotification
{
    public function __construct(public Lead $lead) {}

    public function type(): string
    {
        return 'lead_submitted';
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'New lead: '.$this->lead->name,
            'body' => $this->lead->source.($this->lead->email !== null ? ' · '.$this->lead->email : ''),
            'url' => '/inbox?tab=leads&selected='.$this->lead->id,
        ];
    }

    public function email(): OfficeNotificationMail
    {
        $lead = $this->lead;

        return new OfficeNotificationMail(
            headline: 'New lead from your website: '.$lead->name,
            senderName: $lead->name,
            senderEmail: $lead->email,
            message: $lead->message,
            facts: [
                'Service' => $lead->serviceType?->name,
                'Email' => $lead->email,
                'Phone' => $lead->phone,
            ],
            button: 'See the lead in RoutePilot',
        );
    }
}
