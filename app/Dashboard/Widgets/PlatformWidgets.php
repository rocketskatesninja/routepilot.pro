<?php

declare(strict_types=1);

namespace App\Dashboard\Widgets;

use App\Models\Pool;
use App\Models\ServiceVisit;
use App\Models\Tenant;
use App\Models\User;

/**
 * The platform console widgets (super admin). One method per widget, used by AssembleDashboardData.
 */
trait PlatformWidgets
{
    /**
     * Super-admin: platform-wide totals (cross-tenant).
     *
     * @return array{tiles: list<array<string, mixed>>}
     */
    private function platformStats(): array
    {
        return ['tiles' => [
            ['label' => 'Tenants', 'value' => Tenant::query()->count()],
            ['label' => 'Active', 'value' => Tenant::query()->where('status', 'active')->count(), 'accent' => 'text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Users', 'value' => User::query()->where('role', '!=', 'super_admin')->count()],
            ['label' => 'Pools', 'value' => Pool::query()->count()],
            ['label' => 'Visits/wk', 'value' => ServiceVisit::query()->where('status', 'completed')->where('completed_at', '>=', now()->startOfWeek())->count()],
        ]];
    }

    /**
     * Super-admin: the newest tenants.
     *
     * @return list<array<string, mixed>>
     */
    private function recentTenants(): array
    {
        return Tenant::query()->latest()->limit(6)->get()->map(fn (Tenant $t) => [
            'id' => $t->id,
            'name' => $t->name,
            'status' => $t->getAttribute('status'),
            'logo' => $this->photoUrl($t->getAttribute('logo_path')),
        ])->all();
    }
}
