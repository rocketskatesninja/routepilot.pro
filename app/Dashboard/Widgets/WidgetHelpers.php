<?php

declare(strict_types=1);

namespace App\Dashboard\Widgets;

use App\Models\Route;
use App\Models\RouteStop;
use App\Models\ServiceVisit;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Storage;

/**
 * What several widgets build on: the route map, the recent-activity list, photos and names.
 */
trait WidgetHelpers
{
    /**
     * @param  int|null  $agentId  restrict to a single agent's route, or null for all
     * @return array<string, mixed>
     */
    private function buildRouteMap(User $user, ?int $agentId): array
    {
        $browserKey = config('services.google.browser_maps_key');

        $routes = Route::query()
            ->whereDate('scheduled_date', Tenant::localToday())
            ->when($agentId !== null, fn ($q) => $q->where('agent_id', $agentId))
            ->with([
                'agent:id,first_name,last_name,map_color',
                'stops' => fn ($q) => $q->orderBy('stop_order')->with(['pool:id,name', 'pool.serviceLocation:id,pool_id,lat,lng']),
            ])
            ->get();

        $markers = [];
        foreach ($routes as $route) {
            $color = $this->agentColor($route->agent);
            $agent = $route->agent !== null ? $this->name($route->agent) : null;
            foreach ($route->stops as $stop) {
                $coords = $stop->pool?->coordinates();
                if ($coords === null) {
                    continue;
                }
                $markers[] = [
                    'lat' => $coords[0],
                    'lng' => $coords[1],
                    'order' => $stop->stop_order,
                    'pool' => $stop->pool->getAttribute('name'),
                    'status' => $stop->status,
                    'agent' => $agent,
                    'color' => $color,
                ];
            }
        }

        $tenant = $user->tenant;
        $hq = $tenant !== null && $tenant->lat !== null && $tenant->lng !== null
            ? ['lat' => $tenant->lat, 'lng' => $tenant->lng, 'label' => $tenant->formattedAddress()]
            : null;

        return [
            'maps_key' => is_string($browserKey) && $browserKey !== '' ? $browserKey : null,
            'hq' => $hq,
            'markers' => $markers,
        ];
    }

    private function agentColor(?User $agent): string
    {
        $color = $agent?->getAttribute('map_color');

        return is_string($color) && $color !== '' ? $color : '#0ea5e9';
    }

    /**
     * Recent activity — completed visits (each links to its report) + skipped and missed
     * stops, newest first. Optionally scoped to an agent and/or a set of pools.
     *
     * @param  list<int>|null  $poolIds
     * @return list<array<string, mixed>>
     */
    private function recentActivity(?int $agentId, ?array $poolIds, string $reportPath): array
    {
        $visits = ServiceVisit::query()
            ->where('status', 'completed')
            ->when($agentId !== null, fn ($q) => $q->where('agent_id', $agentId))
            ->when($poolIds !== null, fn ($q) => $q->whereIn('pool_id', $poolIds))
            ->with(['pool:id,name,photo_path', 'agent:id,first_name,last_name,avatar_path'])
            ->latest('completed_at')->limit(8)->get()
            ->map(fn (ServiceVisit $v): array => [
                'key' => 'v'.$v->id,
                'pool' => $v->pool?->getAttribute('name'),
                'pool_photo' => $this->photoUrl($v->pool?->getAttribute('photo_path')),
                'agent' => $this->name($v->agent),
                'on' => Tenant::localDate($v->completed_at),
                'ts' => $v->completed_at?->getTimestamp() ?? 0,
                'status' => 'completed',
                'report_url' => $reportPath.'?selected='.$v->id,
            ]);

        // Stops that didn't happen: skipped ones dated when they were skipped, missed
        // ones by the day nobody serviced them (they're all marked in one nightly run).
        $stops = fn (string $status) => RouteStop::query()
            ->where('status', $status)
            ->whereHas('route', fn ($r) => $agentId !== null ? $r->where('agent_id', $agentId) : $r)
            ->when($poolIds !== null, fn ($q) => $q->whereIn('pool_id', $poolIds))
            ->with(['pool:id,name,photo_path', 'route:id,agent_id,scheduled_date', 'route.agent:id,first_name,last_name,avatar_path']);
        $stopRow = fn (RouteStop $s, ?CarbonInterface $on): array => [
            'key' => 's'.$s->id,
            'pool' => $s->pool?->getAttribute('name'),
            'pool_photo' => $this->photoUrl($s->pool?->getAttribute('photo_path')),
            'agent' => $this->name($s->route?->agent),
            'on' => $on?->toDateString(),
            'ts' => $on?->getTimestamp() ?? 0,
            'status' => $s->status,
            'report_url' => null,
        ];
        $skipped = $stops('skipped')->latest('updated_at')->limit(8)->get()->map(fn (RouteStop $s) => $stopRow($s, $s->updated_at));
        $missed = $stops('missed')
            ->orderByDesc(Route::query()->select('scheduled_date')->whereColumn('routes.id', 'route_stops.route_id'))
            ->limit(8)->get()->map(fn (RouteStop $s) => $stopRow($s, $s->route?->scheduled_date));

        return $visits->concat($skipped)->concat($missed)->sortByDesc('ts')->take(6)
            ->map(fn (array $a): array => collect($a)->except('ts')->all())
            ->values()->all();
    }

    private function photoUrl(mixed $path): ?string
    {
        return is_string($path) && $path !== '' ? Storage::disk('public')->url($path) : null;
    }

    private function name(?User $user): string
    {
        if ($user === null) {
            return '—';
        }
        $name = trim((string) $user->getAttribute('first_name').' '.(string) $user->getAttribute('last_name'));

        return $name !== '' ? $name : '—';
    }
}
