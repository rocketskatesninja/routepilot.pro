<?php

declare(strict_types=1);

namespace App\Dashboard\Widgets;

use App\Models\ChemicalInventory;
use App\Models\Customer;
use App\Models\Pool;
use App\Models\Route;
use App\Models\RouteStop;
use App\Models\ServiceRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BillingService;

/**
 * The office's widgets (company admin). One method per widget, used by AssembleDashboardData.
 */
trait OfficeWidgets
{
    /** @return array{tiles: list<array<string, mixed>>} */
    private function stats(User $user): array
    {
        $stops = Route::query()->whereDate('scheduled_date', Tenant::localToday())->with('stops:id,route_id,status')->get()
            ->flatMap(fn (Route $r) => $r->stops);

        return ['tiles' => [
            ['label' => 'Stops today', 'value' => $stops->count()],
            ['label' => 'Completed', 'value' => $stops->where('status', 'completed')->count(), 'accent' => 'text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Remaining', 'value' => $stops->whereIn('status', RouteStop::DUE)->count()],
            ['label' => 'Techs', 'value' => User::query()->where('tenant_id', $user->getAttribute('tenant_id'))->where('role', 'agent')->where('is_active', true)->count()],
            ['label' => 'Customers', 'value' => Customer::query()->count()],
            ['label' => 'Pools', 'value' => Pool::query()->count()],
        ]];
    }

    /**
     * Today's stops across all agents, as numbered map markers colored by agent,
     * plus the tenant HQ. Stops without geocoded coordinates are dropped. The
     * browser maps key rides along so the widget is self-contained; the widget
     * degrades gracefully when it's absent.
     *
     * @return array<string, mixed>
     */
    /** @return array<string, mixed> */
    private function routeMap(User $user): array
    {
        return $this->buildRouteMap($user, null);
    }

    /** @return array<string, mixed> */
    private function myRoute(User $user): array
    {
        $route = Route::query()
            ->where('agent_id', $user->id)
            ->whereDate('scheduled_date', '>=', Tenant::localToday())
            ->whereHas('stops', fn ($q) => $q->whereIn('status', RouteStop::DUE))
            ->with(['stops' => fn ($q) => $q->with('pool:id,name,photo_path')->orderBy('stop_order')])
            ->orderBy('scheduled_date')
            ->first();

        $date = $route?->scheduled_date;
        $stops = $route !== null ? $route->stops : collect();

        return [
            'label' => $date === null ? null : ($date->toDateString() === Tenant::localToday()->toDateString() ? 'today' : $date->isoFormat('ddd, MMM D')),
            'stops' => $stops->map(fn (RouteStop $s) => [
                'id' => $s->id,
                'pool' => $s->pool?->getAttribute('name'),
                'pool_photo' => $this->photoUrl($s->pool?->getAttribute('photo_path')),
                'status' => $s->status,
            ])->values()->all(),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function requests(): array
    {
        return ServiceRequest::query()
            ->where('status', 'pending')->whereHas('customer')
            ->with(['customer:id,first_name,last_name,photo_path', 'pool:id,name,photo_path', 'serviceType:id,name', 'plan.serviceType:id,name'])
            ->latest('id')->limit(8)->get()
            ->map(fn (ServiceRequest $r) => [
                'id' => $r->id,
                'type' => $r->type,
                'title' => $r->title(),
                'message' => $r->message,
                'customer' => $r->customer?->displayName(),
                'customer_photo' => $this->photoUrl($r->customer?->getAttribute('photo_path')),
                'pool' => $r->pool?->getAttribute('name'),
                'preferred_date' => $r->preferred_date?->toDateString(),
                'on' => Tenant::localDate($r->created_at),
            ])->all();
    }

    /**
     * Recent activity across the tenant (completed visits + skipped and missed stops).
     *
     * @return list<array<string, mixed>>
     */
    private function recentVisits(): array
    {
        return $this->recentActivity(null, null, '/reports');
    }

    /**
     * The next seven days as a strip of stop counts (total + completed), with a
     * daily weather code per day when the tenant has a geocoded address.
     *
     * @return array<string, mixed>
     */
    private function weekStrip(User $user): array
    {
        $routes = Route::query()
            ->whereBetween('scheduled_date', [Tenant::localToday(), Tenant::localToday()->addDays(6)])
            ->with('stops:id,route_id,status')->get();

        $weatherByDate = $this->weatherByDate($user);

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $date = Tenant::localToday()->addDays($i);
            $stops = $routes->filter(fn (Route $r) => $r->scheduled_date->isSameDay($date))->flatMap(fn (Route $r) => $r->stops);
            $weather = $weatherByDate[$date->toDateString()] ?? null;
            $days[] = [
                'date' => $date->toDateString(),
                'dow' => $date->isoFormat('dd'),
                'day' => (int) $date->format('j'),
                'total' => $stops->count(),
                'completed' => $stops->where('status', 'completed')->count(),
                'is_today' => $date->isToday(),
                'code' => $weather['code'] ?? null,
                'high' => $weather['high'] ?? null,
                'low' => $weather['low'] ?? null,
            ];
        }

        return ['days' => $days];
    }

    /**
     * Map of date => {code, high, low} from the tenant's forecast (empty when no
     * address/forecast).
     *
     * @return array<string, array{code: int, high: int, low: int}>
     */
    private function weatherByDate(User $user): array
    {
        $weather = $this->weather($user);
        $forecastDays = is_array($weather['days'] ?? null) ? $weather['days'] : [];

        $map = [];
        foreach ($forecastDays as $day) {
            if (is_array($day) && isset($day['date'], $day['code'], $day['high'], $day['low'])) {
                $map[(string) $day['date']] = [
                    'code' => (int) $day['code'],
                    'high' => (int) $day['high'],
                    'low' => (int) $day['low'],
                ];
            }
        }

        return $map;
    }

    /** @return list<array<string, mixed>> */
    private function todayStops(): array
    {
        return RouteStop::query()
            ->whereHas('route', fn ($q) => $q->whereDate('scheduled_date', Tenant::localToday()))
            ->with(['pool:id,name,photo_path', 'route:id,agent_id', 'route.agent:id,first_name,last_name'])
            ->orderBy('route_id')->orderBy('stop_order')->limit(50)->get()
            ->map(fn (RouteStop $s) => [
                'id' => $s->id,
                'pool' => $s->pool?->getAttribute('name'),
                'pool_photo' => $this->photoUrl($s->pool?->getAttribute('photo_path')),
                'agent' => $s->route?->agent !== null ? $this->name($s->route->agent) : 'Unassigned',
                'status' => $s->status,
            ])->all();
    }

    /** @return array<string, mixed> */
    private function billing(): array
    {
        $balances = app(BillingService::class)->outstandingBalances();

        return [
            'outstanding_total' => round((float) $balances->sum('balance'), 2),
            'customer_count' => $balances->count(),
            'top' => $balances->take(6)->map(fn (array $row) => [
                'customer' => $row['customer']->displayName(),
                'balance' => round((float) $row['balance'], 2),
            ])->values()->all(),
        ];
    }

    /**
     * Chemicals at or below their reorder point, the furthest under it first. `tracked`
     * tells "nothing is low" apart from "nothing is tracked yet".
     *
     * @return array{items: list<array<string, mixed>>, tracked: int}
     */
    private function runningLow(): array
    {
        $chemicals = ChemicalInventory::query()->active()->get();

        return [
            'items' => $chemicals->filter(fn (ChemicalInventory $c): bool => $c->isLowStock())
                ->sortBy(fn (ChemicalInventory $c): float => (float) $c->reorder_threshold > 0 ? (float) $c->current_stock / (float) $c->reorder_threshold : 0.0)
                ->map(fn (ChemicalInventory $c): array => [
                    'id' => $c->id,
                    'name' => $c->chemical_name,
                    'unit' => $c->unit,
                    'stock' => (float) $c->current_stock,
                    'reorder_at' => (float) $c->reorder_threshold,
                ])->values()->all(),
            'tracked' => $chemicals->count(),
        ];
    }
}
