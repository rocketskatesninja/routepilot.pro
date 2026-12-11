<?php

declare(strict_types=1);

namespace App\Dashboard\Widgets;

use App\Models\Customer;
use App\Models\Pool;
use App\Models\RouteStop;
use App\Models\ServiceType;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BillingService;
use App\Services\ChemistryService;
use App\Services\StripeService;

/**
 * A customer's widgets. One method per widget, used by AssembleDashboardData.
 */
trait CustomerWidgets
{
    private ?Customer $customerMemo = null;

    private bool $customerLoaded = false;

    /**
     * Customer: their pools with a chemistry health status.
     *
     * @return array{pools: list<array<string, mixed>>}
     */
    private function myPools(User $user): array
    {
        $customer = $this->customerFor($user);
        if ($customer === null) {
            return ['pools' => []];
        }
        $chem = app(ChemistryService::class);

        return ['pools' => $customer->pools->map(function (Pool $pool) use ($chem): array {
            $health = $chem->healthOf($pool->latestReading);

            return ['id' => $pool->id, 'name' => $pool->name, 'photo' => $this->photoUrl($pool->getAttribute('photo_path')), 'health' => $health];
        })->all()];
    }

    /**
     * Customer: their next scheduled visit.
     *
     * @return array<string, mixed>|null
     */
    private function nextVisit(User $user): ?array
    {
        $customer = $this->customerFor($user);
        if ($customer === null) {
            return null;
        }

        $next = RouteStop::query()
            ->whereIn('pool_id', $customer->pools->pluck('id'))->whereIn('status', RouteStop::DUE)
            ->whereHas('route', fn ($q) => $q->whereDate('scheduled_date', '>=', Tenant::localToday()))
            ->with(['route:id,scheduled_date', 'pool:id,name'])->get()
            ->sortBy(fn (RouteStop $s) => $s->route?->scheduled_date)->first();

        return $next !== null ? [
            'pool' => $next->pool?->getAttribute('name'),
            'date' => $next->route?->scheduled_date?->toDateString(),
        ] : null;
    }

    /**
     * Customer: outstanding balance + autopay state.
     *
     * @return array{balance: float, autopay: bool}
     */
    private function accountBalance(User $user): array
    {
        $customer = $this->customerFor($user);

        return [
            'balance' => $customer !== null ? (float) app(BillingService::class)->outstandingForCustomer($customer) : 0.0,
            'autopay' => $customer !== null && (bool) $customer->getAttribute('autopay_enabled'),
        ];
    }

    /**
     * Customer: what they owe and whether they can pay it here (online payment set
     * up, and not already on autopay).
     *
     * @return array{balance: float, autopay: bool, can_pay: bool}
     */
    private function payBill(User $user): array
    {
        return [...$this->accountBalance($user), 'can_pay' => app(StripeService::class)->configured()];
    }

    /**
     * Customer: a few of the services the company offers them, cheapest first, each
     * to request from the Services page.
     *
     * @return array{services: list<array<string, mixed>>, total: int}
     */
    private function requestService(): array
    {
        $offered = ServiceType::query()->requestable()->orderBy('price');

        return [
            'services' => (clone $offered)->limit(4)->get(['id', 'name', 'price', 'frequency'])
                ->map(fn (ServiceType $t): array => ['id' => $t->id, 'name' => $t->name, 'price' => $t->customerPrice(), 'frequency' => $t->frequency])
                ->values()->all(),
            'total' => $offered->count(),
        ];
    }

    /**
     * Customer: recent visits to their pools (rendered by the Recent-visits widget).
     *
     * @return list<array<string, mixed>>
     */
    private function customerVisits(User $user): array
    {
        $customer = $this->customerFor($user);
        if ($customer === null) {
            return [];
        }

        return $this->recentActivity(null, $customer->pools->pluck('id')->all(), '/history');
    }

    /** The acting customer record (memoized per request). */
    private function customerFor(User $user): ?Customer
    {
        if (! $this->customerLoaded) {
            $this->customerMemo = Customer::query()->where('user_id', $user->id)->with('pools')->first();
            $this->customerLoaded = true;
        }

        return $this->customerMemo;
    }
}
