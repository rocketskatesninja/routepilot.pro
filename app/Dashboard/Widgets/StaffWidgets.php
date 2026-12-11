<?php

declare(strict_types=1);

namespace App\Dashboard\Widgets;

use App\Dashboard\Advisories;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WorkOrder;
use App\Notifications\InAppNotification;
use App\Policies\WorkOrderPolicy;
use App\Services\WeatherService;

/**
 * Widgets the office and techs share. One method per widget, used by AssembleDashboardData.
 */
trait StaffWidgets
{
    /** @var array<string, mixed>|null */
    private ?array $weatherMemo = null;

    private bool $weatherLoaded = false;

    /**
     * The tenant's forecast, memoized — both the weather and week-strip widgets
     * use it, so it's computed at most once per request.
     *
     * @return array<string, mixed>|null
     */
    private function weather(User $user): ?array
    {
        if ($this->weatherLoaded) {
            return $this->weatherMemo;
        }
        $this->weatherLoaded = true;

        $tenant = $user->tenant;
        if ($tenant === null || $tenant->lat === null || $tenant->lng === null) {
            return null; // no geocoded address → widget prompts to set one
        }

        // Has an address: a forecast, or an explicit "unavailable" marker so the
        // widget doesn't wrongly tell them to set an address they already have.
        return $this->weatherMemo = app(WeatherService::class)->forecast((float) $tenant->lat, (float) $tenant->lng)
            ?? ['unavailable' => true];
    }

    /** @return list<array<string, mixed>> */
    private function notifications(User $user): array
    {
        return $user->notifications()->latest()->limit(8)->get()->map(InAppNotification::row(...))->all();
    }

    /**
     * The five most pressing open work orders: the whole list for admins and Tech+,
     * just their own for a tech (as on the Work orders page).
     *
     * @return array{orders: list<array<string, mixed>>, open: int, mine: bool}
     */
    private function workOrders(User $user): array
    {
        $mine = ! WorkOrderPolicy::runsTheList($user);
        $open = WorkOrder::query()->open()->visibleTo($user);

        return [
            'orders' => (clone $open)->pressingFirst()->limit(5)
                ->with(['pool:id,name,customer_id', 'pool.customer:id,first_name,last_name', 'assignee:id,first_name,last_name'])
                ->get()->map(fn (WorkOrder $o): array => [
                    'id' => $o->id,
                    'title' => $o->title,
                    'urgent' => $o->urgent,
                    'overdue' => $o->isOverdue(),
                    'due_on' => $o->due_on?->toDateString(),
                    'pool' => $o->pool?->name,
                    'customer' => $o->pool?->customer?->displayName(),
                    'assignee' => $o->assignee?->displayName(),
                ])->values()->all(),
            'open' => $open->count(),
            'mine' => $mine,
        ];
    }

    /**
     * What needs attention now, worst first: the company's for an admin, their own day's for a tech.
     *
     * @return array{items: list<array<string, mixed>>, tech: bool}
     */
    private function advisories(User $user): array
    {
        $tech = $user->getAttribute('role') === 'agent';
        $weather = $this->weather($user);

        return [
            'items' => $tech ? Advisories::forAgent($user, $weather) : Advisories::forAdmin($user, $weather),
            'tech' => $tech,
        ];
    }
}
