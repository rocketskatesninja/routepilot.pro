<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\DeleteReport;
use App\Actions\UpdateReport;
use App\Http\Requests\UpdateReportRequest;
use App\Models\AuditLog;
use App\Models\Charge;
use App\Models\ChemicalInventory;
use App\Models\ChemicalTreatment;
use App\Models\Customer;
use App\Models\Pool;
use App\Models\ServiceVisit;
use App\Models\Tenant;
use App\Models\User;
use App\Support\NameSearch;
use App\Support\NavCounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Back-office Reports screen — completed service visits on the table+drawer
 * pattern. The drawer is the full visit report: readings, treatments, tasks,
 * and notes. The office and Agent+ agents see every report; other agents see
 * only their own. Admins edit or delete any report, agents edit their own.
 */
class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorizeStaff($request);
        $user = $request->user();
        $ownOnly = $user?->isAgent() === true && ! $user->isAgentPlus();
        if ($user?->isAdmin() === true) {
            NavCounts::sawReports($user); // clears the sidebar's Reports number
        }

        $search = trim((string) $request->string('search'));

        $query = ServiceVisit::query()
            ->where('status', 'completed')
            ->when($ownOnly, fn ($q) => $q->where('agent_id', $user?->id))
            // Search by pool, customer or tech.
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->whereHas('pool', fn ($p) => $p->where(fn ($p) => $p
                    ->where('name', 'like', NameSearch::like($search))
                    ->orWhereHas('customer', fn ($c) => NameSearch::person($c, $search))))
                ->orWhereHas('agent', fn ($a) => NameSearch::person($a, $search))))
            ->with(['pool:id,name,customer_id,photo_path', 'pool.customer:id,first_name,last_name,photo_path', 'agent:id,first_name,last_name,avatar_path']);

        // Relation columns sort via correlated subqueries — no joins, so the
        // tenant scope's `tenant_id` stays unambiguous.
        $sort = $this->applySort($query, $request, [
            'date' => 'completed_at',
            'pool' => fn ($q, $dir) => $q->orderBy(Pool::query()->select('name')->whereColumn('pools.id', 'service_visits.pool_id'), $dir),
            'customer' => fn ($q, $dir) => $q->orderBy(
                Customer::query()->select('first_name')
                    ->whereIn('customers.id', Pool::query()->select('customer_id')->whereColumn('pools.id', 'service_visits.pool_id'))
                    ->limit(1),
                $dir,
            ),
            'agent' => fn ($q, $dir) => $q->orderBy(User::query()->select('first_name')->whereColumn('users.id', 'service_visits.agent_id'), $dir),
        ], 'date', 'desc');
        // Visits that tie (same pool, customer or agent) read newest first.
        $query->orderByDesc('completed_at')->orderByDesc('id');

        $visits = $query
            ->paginate($this->perPage($request))
            ->withQueryString()
            ->through(fn (ServiceVisit $v) => [
                'id' => $v->id,
                'completed_on' => Tenant::localDate($v->completed_at),
                'pool' => $v->pool?->name,
                'pool_photo' => $this->photoUrl($v->pool?->getAttribute('photo_path')),
                'customer' => $v->pool?->customer?->displayName(),
                'customer_photo' => $this->photoUrl($v->pool?->customer?->getAttribute('photo_path')),
                'agent' => $v->agent?->displayName(),
                'agent_photo' => $this->photoUrl($v->agent?->getAttribute('avatar_path')),
            ]);

        $selected = null;
        $selectedId = $request->integer('selected');
        if ($selectedId > 0) {
            $visit = ServiceVisit::query()
                ->when($ownOnly, fn ($q) => $q->where('agent_id', $user?->id))
                ->with([
                    'pool:id,name,customer_id,custom_target_ranges', 'pool.customer:id,first_name,last_name', 'agent:id,first_name,last_name,role',
                    'serviceSubscription.serviceType:id,name', 'chemicalReading', 'treatments.chemical:id,kind,part_number', 'tasks', 'photos',
                    'workOrder:id,service_visit_id,title,details,urgent,status',
                ])
                ->find($selectedId);
            if ($visit !== null) {
                $selected = $this->toDetail($visit);
                // Admins may edit any report; an agent only their own. Only admins delete.
                $selected['can_edit'] = $this->canManage($request->user())
                    || (int) $visit->getAttribute('agent_id') === $request->user()?->id;
                $selected['can_delete'] = $this->canManage($request->user());
                // What deleting it would cancel on the bill (the visit, and its chemicals), for the confirm prompt.
                $charges = $request->user()?->tenant?->customer_billing !== false
                    ? Charge::query()->active()->where('service_visit_id', $visit->id)->with('invoice:id,number')->get()
                    : collect();
                $selected['charge'] = $charges->isEmpty() ? null : [
                    'amount' => round((float) $charges->sum(fn (Charge $c): float => $c->total()), 2),
                    'invoice' => $charges->first(fn (Charge $c): bool => $c->invoice !== null)?->invoice?->number,
                ];
                // Billed once (see BillingService::chargeSupplies), so the edit form says changes won't follow.
                $selected['chemicals_billed'] = $charges->contains('kind', 'chemicals');
                $selected['parts_billed'] = $charges->contains('kind', 'parts');
                // Recent chlorine/pH for this pool → the drawer's chemistry trend.
                $trendVisits = ServiceVisit::query()
                    ->where('pool_id', $visit->getAttribute('pool_id'))
                    ->where('status', 'completed')
                    ->latest('completed_at')
                    ->with('chemicalReading')
                    ->limit(8)->get()->reverse()->values();
                $selected['trend'] = ServiceVisit::chemistryTrend($trendVisits);
            }
        }

        return Inertia::render('reports/Index', [
            'visits' => $visits,
            'selected' => $selected,
            // What the edit form picks chemicals and parts from (only needed with a report open).
            ...$this->pickers($selected !== null),
            'filters' => ['search' => $search],
            'sort' => $sort,
        ]);
    }

    public function update(UpdateReportRequest $request, ServiceVisit $visit, UpdateReport $action): RedirectResponse
    {
        $action->handle($visit, $request->validated(), (int) $request->user()?->id);

        return back()->with('success', 'Report updated.');
    }

    /** Delete a report and undo what it did — see DeleteReport. Admins only. */
    public function destroy(Request $request, ServiceVisit $visit, DeleteReport $action): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $summary = [
            'pool' => $visit->pool()->withTrashed()->value('name'),
            'completed_on' => Tenant::localDate($visit->completed_at),
            'agent_id' => $visit->getAttribute('agent_id'),
        ];
        $cancelled = $action->handle($visit, $request->user());
        AuditLog::record($request->user(), 'report.deleted', $visit, [...$summary, 'charge_cancelled' => $cancelled > 0 ? $cancelled : null]);

        return back()->with('success', 'Report deleted.'.($cancelled > 0 ? ' What it was billed was cancelled.' : ''));
    }

    /**
     * The active chemicals and repair parts the edit form picks from, in one query.
     *
     * @return array{chemicals: list<array<string, mixed>>, parts: list<array<string, mixed>>}
     */
    private function pickers(bool $needed): array
    {
        [$parts, $chemicals] = ($needed ? ChemicalInventory::query()->active()->when(request()->user()?->tenant?->inventory_tracking === false, fn ($q) => $q->chemicals())->orderBy('chemical_name')->get(['id', 'chemical_name', 'kind', 'part_number', 'unit']) : collect())
            ->partition(fn (ChemicalInventory $c): bool => $c->isPart());

        return [
            'chemicals' => $chemicals->map(fn (ChemicalInventory $c): array => ['id' => $c->id, 'name' => $c->chemical_name, 'unit' => $c->unit])->values()->all(),
            'parts' => $parts->map(fn (ChemicalInventory $c): array => ['id' => $c->id, 'name' => $c->chemical_name, 'part_number' => $c->part_number])->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function toDetail(ServiceVisit $visit): array
    {
        $reading = $visit->chemicalReading;
        [$parts, $chemicals] = $visit->treatments->partition(fn (ChemicalTreatment $t): bool => $t->isPart());

        return [
            'id' => $visit->id,
            'pool' => $visit->pool?->name,
            'service' => $visit->serviceSubscription?->serviceType?->name,
            // The pool's own healthy ranges, so the water test reads against what the tech works to.
            'targets' => $visit->pool?->custom_target_ranges,
            'customer' => $visit->pool?->customer?->displayName(),
            'customer_id' => $visit->pool?->customer?->getKey(),
            'agent' => $visit->agent?->displayName(),
            'agent_id' => $visit->agent?->isAgent() === true ? $visit->agent->id : null, // People opens techs only, so only they're linked
            // The office typed this in for the tech (staff see it; the customer sees the tech).
            'entered_by' => $visit->entered_by_id !== null && $visit->entered_by_id !== $visit->agent_id ? $visit->enteredBy?->displayName() : null,
            'completed_on' => Tenant::localDate($visit->completed_at), // the company's day, not UTC's
            'notes' => $visit->notes,
            'office_notes' => $visit->office_notes,
            // The work order the tech raised on this visit, if any.
            'work_order' => $visit->workOrder === null ? null : $visit->workOrder->only(['id', 'title', 'details', 'urgent', 'status']),
            'reading' => $reading !== null ? [
                'free_chlorine' => $reading->free_chlorine,
                'total_chlorine' => $reading->total_chlorine,
                'ph' => $reading->ph,
                'alkalinity' => $reading->alkalinity,
                'calcium_hardness' => $reading->calcium_hardness,
                'cyanuric_acid' => $reading->cyanuric_acid,
                'salt' => $reading->salt,
                'water_temperature' => $reading->water_temperature,
                'lsi_score' => $reading->lsi_score,
            ] : null,
            // Chemicals added, and repair parts used (rows of the same table, told apart by their item).
            'treatments' => $chemicals->map(fn ($t) => [
                'chemical_id' => $t->getAttribute('chemical_inventory_id'), // null: typed before the chemical list
                'name' => $t->getAttribute('chemical_name'),
                'amount' => (float) $t->getAttribute('amount'),
                'unit' => $t->getAttribute('unit'),
            ])->values()->all(),
            'parts' => $parts->map(fn ($t) => [
                'part_id' => $t->getAttribute('chemical_inventory_id'),
                'name' => $t->getAttribute('chemical_name'),
                'part_number' => $t->chemical?->part_number,
                'amount' => (float) $t->getAttribute('amount'),
            ])->values()->all(),
            'tasks' => $visit->tasks->map(fn ($t) => [
                'name' => $t->getAttribute('task_name'),
                'done' => (bool) $t->getAttribute('is_completed'),
            ])->all(),
            'photos' => $visit->photos
                ->map(fn ($p) => $this->photoUrl($p->getAttribute('photo_path')))
                ->filter()
                ->values()
                ->all(),
        ];
    }
}
