<?php

declare(strict_types=1);

namespace App\Dashboard\Widgets;

use App\Models\Route;
use App\Models\RouteStop;
use App\Models\ServiceVisit;
use App\Models\Tenant;
use App\Models\User;

/**
 * A tech's widgets. One method per widget, used by AssembleDashboardData.
 */
trait TechWidgets
{
    /**
     * Agent: today's progress (stops + this week).
     *
     * @return array{tiles: list<array<string, mixed>>}
     */
    private function agentStats(User $user): array
    {
        $route = Route::query()->where('agent_id', $user->id)->whereDate('scheduled_date', Tenant::localToday())
            ->with('stops:id,route_id,status')->first();
        $stops = $route !== null ? $route->stops : collect();
        $week = ServiceVisit::query()->where('agent_id', $user->id)->where('status', 'completed')
            ->where('completed_at', '>=', Tenant::localToday()->startOfWeek()->utc())->count(); // the company's week, not UTC's

        return ['tiles' => [
            ['label' => 'Stops today', 'value' => $stops->count()],
            ['label' => 'Completed', 'value' => $stops->where('status', 'completed')->count(), 'accent' => 'text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Remaining', 'value' => $stops->whereIn('status', RouteStop::DUE)->count()],
            ['label' => 'Done this week', 'value' => $week],
        ]];
    }

    /**
     * Agent: today's route stops (rendered by the My-route widget).
     *
     * @return array<string, mixed>
     */
    private function agentRoute(User $user): array
    {
        $route = Route::query()->where('agent_id', $user->id)->whereDate('scheduled_date', Tenant::localToday())
            ->with(['stops' => fn ($q) => $q->with('pool:id,name,photo_path')->orderBy('stop_order')])->first();
        $stops = $route !== null ? $route->stops : collect();

        return [
            'label' => 'today',
            'stops' => $stops->map(fn (RouteStop $s) => [
                'id' => $s->id,
                'pool' => $s->pool?->getAttribute('name'),
                'pool_photo' => $this->photoUrl($s->pool?->getAttribute('photo_path')),
                'status' => $s->status,
            ])->values()->all(),
        ];
    }

    /**
     * An agent's own route for today, mapped — same shape as the admin route map.
     *
     * @return array<string, mixed>
     */
    private function agentRouteMap(User $user): array
    {
        return $this->buildRouteMap($user, $user->id);
    }

    /**
     * The agent's own recent activity.
     *
     * @return list<array<string, mixed>>
     */
    private function agentVisits(User $user): array
    {
        return $this->recentActivity($user->id, null, '/reports');
    }
}
