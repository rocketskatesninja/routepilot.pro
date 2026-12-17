<?php

declare(strict_types=1);

use App\Actions\CaptureLead;
use App\Actions\CreateServiceRequest;
use App\Mail\OfficeNotificationMail;
use App\Models\Customer;
use App\Models\Pool;
use App\Models\Tenant;
use App\Models\User;
use App\Support\NotificationTypes;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->tenant = Tenant::factory()->create();
    $this->tenant->bind();
    $this->admin = User::factory()->for($this->tenant)->create();
    $this->customer = Customer::factory()->for($this->tenant)->create(['first_name' => 'Jan', 'last_name' => 'Harris', 'email' => 'jan@example.com']);
    $this->pool = Pool::factory()->for($this->tenant)->for($this->customer)->create(['name' => 'Harris Pool']);
});

test('a customer\'s message is emailed to the company\'s admins, and opens it in the inbox', function () {
    User::factory()->create(); // another company's admin hears nothing
    $request = app(CreateServiceRequest::class)->handle(['type' => 'other', 'message' => "Come <b>anytime</b>\nThanks", 'pool_id' => $this->pool->id], $this->customer);

    Mail::assertQueuedCount(1);
    Mail::assertQueued(OfficeNotificationMail::class, function (OfficeNotificationMail $mail) use ($request) {
        $mail->assertTo($this->admin->email);
        $mail->assertHasReplyTo('jan@example.com');
        $mail->assertSeeInHtml('Jan Harris wrote');
        $mail->assertSeeInHtml('Come <b>anytime</b>'); // shown as typed, never as HTML
        $mail->assertSeeInHtml('Harris Pool');
        $mail->assertDontSeeInHtml('Until'); // details they left out aren't listed
        $this->actingAs($this->admin)->get($mail->openUrl)->assertRedirect('/inbox?selected='.$request->id);

        return str_starts_with($mail->envelope()->subject, 'Jan Harris: ');
    });
    expect($this->admin->unreadNotifications()->count())->toBe(0);
});

test('a website lead is emailed too, with how to reach them', function () {
    app(CaptureLead::class)->handle($this->tenant->id, ['name' => 'Pat Lee', 'phone' => '912-555-0104', 'message' => 'Need a weekly cleaning', 'source' => 'contact'], null);

    Mail::assertQueued(OfficeNotificationMail::class, function (OfficeNotificationMail $mail) {
        $mail->assertSeeInHtml('912-555-0104');
        $mail->assertSeeInHtml('Need a weekly cleaning');

        return $mail->envelope()->replyTo === []; // they left no email
    });
});

test('turning the type off, or an unverified address, stops the email', function () {
    NotificationTypes::set($this->admin, ['service_request' => false]);
    User::factory()->for($this->tenant)->unverified()->create();

    app(CreateServiceRequest::class)->handle(['type' => 'other', 'message' => 'Hi'], $this->customer);

    Mail::assertNothingOutgoing();
});
