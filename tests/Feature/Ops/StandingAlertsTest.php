<?php

declare(strict_types=1);

use App\Models\Customer;
use App\Models\Pool;
use App\Models\ServiceSubscription;
use App\Models\ServiceType;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\OpsAlert;
use App\Services\DailyOpsChecks;

/*
 * The morning alerts are standing: the bell holds one of each kind, however
 * many mornings the problem lasts, and drops it when the problem is fixed.
 */

beforeEach(function () {
    $this->tenant = Tenant::factory()->create();
    app()->instance('tenant_id', $this->tenant->id);
    $this->admin = User::factory()->for($this->tenant)->create();
    $this->service = ServiceType::factory()->for($this->tenant)->create();
    $this->customer = Customer::factory()->for($this->tenant)->create();
});

/** A pool on an active plan nobody is assigned to. */
function unassignedPool(): ServiceSubscription
{
    $pool = Pool::factory()->for(test()->tenant)->for(test()->customer)->create();

    return ServiceSubscription::factory()->for($pool)->create(['service_type_id' => test()->service->id, 'assigned_agent_id' => null]);
}

/** The admin's alerts of one kind, after a morning's checks. */
function morning(string $kind = 'unassigned_pools')
{
    app(DailyOpsChecks::class)->run(test()->tenant->id);

    return test()->admin->notifications()->where('type', OpsAlert::class)->where('data->kind', $kind)->get();
}

test('a problem that lasts keeps one alert, and a read one stays read', function () {
    unassignedPool();
    $first = morning();
    expect($first)->toHaveCount(1);
    $first->first()->markAsRead();

    $second = morning();
    expect($second)->toHaveCount(1)
        ->and($second->first()->id)->toBe($first->first()->id)
        ->and($second->first()->read_at)->not->toBeNull();
});

test('when the numbers change the alert is replaced and unread again', function () {
    unassignedPool();
    morning()->first()->markAsRead();
    unassignedPool();

    $alerts = morning();
    expect($alerts)->toHaveCount(1)
        ->and($alerts->first()->data['body'])->toStartWith('2 pools')
        ->and($alerts->first()->read_at)->toBeNull();
});

test('a fixed problem takes its alert away', function () {
    $plan = unassignedPool();
    expect(morning())->toHaveCount(1);

    $plan->update(['assigned_agent_id' => User::factory()->agent()->for($this->tenant)->create()->id]);
    expect(morning())->toHaveCount(0);
});

test('earlier daily copies collapse into one', function () {
    unassignedPool();
    foreach (range(1, 3) as $day) {
        $this->admin->notify(new OpsAlert('unassigned_pools', 'Unassigned pools', "old copy {$day}", '/schedule'));
    }

    expect(morning())->toHaveCount(1);
});
