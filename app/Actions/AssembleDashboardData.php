<?php

declare(strict_types=1);

namespace App\Actions;

use App\Dashboard\Widgets\CustomerWidgets;
use App\Dashboard\Widgets\OfficeWidgets;
use App\Dashboard\Widgets\PlatformWidgets;
use App\Dashboard\Widgets\StaffWidgets;
use App\Dashboard\Widgets\TechWidgets;
use App\Dashboard\Widgets\WidgetHelpers;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;

/**
 * Assemble the data each ENABLED dashboard widget needs — only computes what's
 * shown (mirrors AssembleLandingData). Tenant-scoped via the bound tenant.
 * The widgets themselves live in App\Dashboard\Widgets, grouped by who sees them.
 */
class AssembleDashboardData
{
    use CustomerWidgets, OfficeWidgets, PlatformWidgets, StaffWidgets, TechWidgets, WidgetHelpers;

    /**
     * @param  list<string>  $enabled
     * @return array<string, mixed>
     */
    public function handle(User $user, array $enabled): array
    {
        $builders = [
            // tenant_admin
            'stats' => fn () => $this->stats($user),
            'route_map' => fn () => $this->routeMap($user),
            'my_route' => fn () => $this->myRoute($user),
            'requests' => fn () => $this->requests(),
            'recent_visits' => fn () => $this->recentVisits(),
            'week_strip' => fn () => $this->weekStrip($user),
            'today_stops' => fn () => $this->todayStops(),
            'weather' => fn () => $this->weather($user),
            'billing_summary' => fn () => $this->billing(),
            'notifications' => fn () => $this->notifications($user),
            'work_orders' => fn () => $this->workOrders($user),
            'running_low' => fn () => $this->runningLow(),
            'advisories' => fn () => $this->advisories($user),
            // agent
            'agent_stats' => fn () => $this->agentStats($user),
            'agent_route' => fn () => $this->agentRoute($user),
            'agent_route_map' => fn () => $this->agentRouteMap($user),
            'agent_visits' => fn () => $this->agentVisits($user),
            // customer
            'my_pools' => fn () => $this->myPools($user),
            'next_visit' => fn () => $this->nextVisit($user),
            'customer_visits' => fn () => $this->customerVisits($user),
            'pay_bill' => fn () => $this->payBill($user),
            'request_service' => fn () => $this->requestService(),
            // super_admin
            'platform_stats' => fn () => $this->platformStats(),
            'recent_tenants' => fn () => $this->recentTenants(),
        ];

        $data = [];
        foreach ($builders as $key => $build) {
            if (in_array($key, $enabled, true)) {
                $data[$key] = $build();
            }
        }

        return $data;
    }
}
