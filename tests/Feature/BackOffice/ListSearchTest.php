<?php

declare(strict_types=1);

use App\Models\Customer;
use App\Models\Lead;
use App\Models\Pool;
use App\Models\ServiceRequest;
use App\Models\ServiceType;
use App\Models\ServiceVisit;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WorkOrder;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * The search boxes on Reports, Work orders and Requests: each narrows its own
 * list by what the rows show (pool, customer, person, title, message).
 */

beforeEach(function () {
    $this->tenant = Tenant::factory()->create();
    app()->instance('tenant_id', $this->tenant->id);
    $this->admin = User::factory()->for($this->tenant)->create();
    $this->dana = User::factory()->agent()->for($this->tenant)->create(['first_name' => 'Dana', 'last_name' => 'Whitfield']);
    $this->omar = User::factory()->agent()->for($this->tenant)->create(['first_name' => 'Omar', 'last_name' => 'Castillo']);

    $anderson = Customer::factory()->for($this->tenant)->create(['first_name' => 'Robert', 'last_name' => 'Anderson']);
    $nguyen = Customer::factory()->for($this->tenant)->create(['first_name' => 'Linh', 'last_name' => 'Nguyen']);
    $this->andersonPool = Pool::factory()->for($this->tenant)->for($anderson)->create(['name' => 'Backyard lap pool']);
    $this->nguyenPool = Pool::factory()->for($this->tenant)->for($nguyen)->create(['name' => 'Rooftop spa']);
});

/** The ids a list page shows for a search. */
function searchIds(string $url, string $prop): array
{
    $ids = [];
    test()->actingAs(test()->admin)->get($url)->assertOk()
        ->assertInertia(function (Assert $page) use (&$ids, $prop) {
            $ids = array_column($page->toArray()['props'][$prop]['data'], 'id');
        });
    sort($ids);

    return $ids;
}

test('reports are searched by pool, customer or tech', function () {
    $a = ServiceVisit::factory()->for($this->tenant)->for($this->andersonPool)->create(['agent_id' => $this->dana->id, 'status' => 'completed', 'completed_at' => now()]);
    $b = ServiceVisit::factory()->for($this->tenant)->for($this->nguyenPool)->create(['agent_id' => $this->omar->id, 'status' => 'completed', 'completed_at' => now()]);

    expect(searchIds('/reports', 'visits'))->toBe([$a->id, $b->id])
        ->and(searchIds('/reports?search=rooftop', 'visits'))->toBe([$b->id])
        ->and(searchIds('/reports?search=robert+anderson', 'visits'))->toBe([$a->id])
        ->and(searchIds('/reports?search=castillo', 'visits'))->toBe([$b->id])
        ->and(searchIds('/reports?search=nobody', 'visits'))->toBe([]);

    $this->actingAs($this->admin)->get('/reports?search=rooftop')
        ->assertInertia(fn (Assert $page) => $page->where('filters.search', 'rooftop'));
});

test('an agent searching reports still only finds their own', function () {
    ServiceVisit::factory()->for($this->tenant)->for($this->andersonPool)->create(['agent_id' => $this->dana->id, 'status' => 'completed', 'completed_at' => now()]);

    $this->actingAs($this->omar)->get('/reports?search=backyard')
        ->assertInertia(fn (Assert $page) => $page->has('visits.data', 0));
});

test('work orders are searched by title, pool, customer or assignee', function () {
    $a = WorkOrder::factory()->for($this->tenant)->create(['title' => 'Replace the skimmer lid', 'pool_id' => $this->andersonPool->id, 'assigned_to' => $this->dana->id]);
    $b = WorkOrder::factory()->for($this->tenant)->create(['title' => 'Fix heater', 'pool_id' => $this->nguyenPool->id, 'assigned_to' => $this->omar->id]);

    expect(searchIds('/work-orders?search=skimmer', 'orders'))->toBe([$a->id])
        ->and(searchIds('/work-orders?search=rooftop', 'orders'))->toBe([$b->id])
        ->and(searchIds('/work-orders?search=nguyen', 'orders'))->toBe([$b->id])
        ->and(searchIds('/work-orders?search=dana', 'orders'))->toBe([$a->id])
        ->and(searchIds('/work-orders?search=skimmer&status=done', 'orders'))->toBe([]);
});

test('requests are searched by customer, pool, service or message', function () {
    $service = ServiceType::factory()->for($this->tenant)->create(['name' => 'Green pool cleanup']);
    $a = ServiceRequest::create(['customer_id' => $this->andersonPool->customer_id, 'pool_id' => $this->andersonPool->id, 'type' => 'service', 'service_type_id' => $service->id]);
    $b = ServiceRequest::create(['customer_id' => $this->nguyenPool->customer_id, 'pool_id' => $this->nguyenPool->id, 'type' => 'other', 'message' => 'The gate code changed']);

    expect(searchIds('/inbox?search=anderson', 'rows'))->toBe([$a->id])
        ->and(searchIds('/inbox?search=rooftop', 'rows'))->toBe([$b->id])
        ->and(searchIds('/inbox?search=cleanup', 'rows'))->toBe([$a->id])
        ->and(searchIds('/inbox?search=gate+code', 'rows'))->toBe([$b->id]);
});

test('website leads are searched by name, email, phone or message', function () {
    $a = Lead::create(['name' => 'Priya Raman', 'email' => 'priya@example.test', 'source' => 'contact', 'message' => 'Do you service saltwater pools?']);
    $b = Lead::create(['name' => 'Tom Baker', 'phone' => '912-555-0142', 'source' => 'quote']);

    expect(searchIds('/inbox?tab=leads&search=raman', 'rows'))->toBe([$a->id])
        ->and(searchIds('/inbox?tab=leads&search=priya@', 'rows'))->toBe([$a->id])
        ->and(searchIds('/inbox?tab=leads&search=555-0142', 'rows'))->toBe([$b->id])
        ->and(searchIds('/inbox?tab=leads&search=saltwater', 'rows'))->toBe([$a->id]);
});
