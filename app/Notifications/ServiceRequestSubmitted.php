<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Mail\OfficeNotificationMail;
use App\Models\ServiceRequest;

/**
 * In-app notification and email to tenant admins when a customer sends a
 * request; it opens that request in the inbox.
 */
class ServiceRequestSubmitted extends InAppNotification
{
    public function __construct(public ServiceRequest $serviceRequest) {}

    public function type(): string
    {
        return 'service_request';
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $request = $this->serviceRequest;

        return [
            'title' => 'New request: '.$request->title(),
            'body' => trim(($request->customer?->displayName() ?? '').($request->message !== null ? ' — '.$request->message : '')),
            'url' => '/inbox?selected='.$request->id,
        ];
    }

    public function email(): OfficeNotificationMail
    {
        $request = $this->serviceRequest;
        $customer = $request->customer;
        $name = $customer?->displayName() ?? 'A customer';

        return new OfficeNotificationMail(
            headline: $name.': '.$request->title(),
            senderName: $name,
            senderEmail: $customer?->email,
            message: $request->message,
            facts: [
                'Pool' => $request->pool?->name,
                $request->type === 'hold' ? 'From' : 'Date' => $request->preferred_date?->format('l, F j'),
                'Until' => $request->ends_on?->format('l, F j'),
                'Phone' => $customer?->phone,
            ],
            button: 'Answer in RoutePilot',
        );
    }
}
