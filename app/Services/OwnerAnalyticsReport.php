<?php

namespace App\Services;

use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Everything the owner's Analytics page shows: money collected and billed month by month, revenue and occupancy of
 * every PG, rent status, tenants coming and going, leads and credits. One PG or all of them, the last 6 or 12 months.
 * A few grouped queries for all PGs together, never one set of queries per PG.
 */
class OwnerAnalyticsReport
{
    public function make(User $owner, ?int $propertyId, int $months): array
    {
        $months = in_array($months, [3, 6, 12], true) ? $months : 6;
        $managed = collect($owner->getManagedPropertyIds())->map(fn ($i) => (int) $i)->all();
        $scope = ($propertyId && in_array($propertyId, $managed, true)) ? [$propertyId] : $managed;

        $keys = [];
        $labels = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $m = now()->startOfMonth()->subMonths($i);
            $keys[] = $m->format('Y-m');
            $labels[] = $m->format('M y');
        }
        $thisKey = now()->format('Y-m');
        $lastKey = now()->subMonthNoOverflow()->format('Y-m');
        $from = now()->startOfMonth()->subMonths($months - 1);

        $properties = Property::whereIn('id', $managed)->with('locality')->orderBy('name')->get();
        $inScope = $properties->whereIn('id', $scope)->values();

        $none = !$scope;
        $zeros = array_fill(0, count($keys), 0);

        // ---- money ----
        $paymentRows = $none ? collect() : DB::table('rent_payments as p')
            ->join('rent_bills as b', 'b.id', '=', 'p.rent_bill_id')
            ->whereIn('b.property_id', $scope)->whereNull('b.deleted_at')
            ->where('p.paid_at', '>=', $from)
            ->selectRaw("b.property_id, date_format(p.paid_at, '%Y-%m') as ym, p.payment_method as method, sum(p.amount) as amount")
            ->groupBy('b.property_id', 'ym', 'method')->get();

        $collectedByMonth = array_combine($keys, $zeros);
        $collectedByProperty = [];
        $thisMonthByProperty = [];
        $byMethod = [];
        foreach ($paymentRows as $r) {
            if (array_key_exists($r->ym, $collectedByMonth)) {
                $collectedByMonth[$r->ym] += (float) $r->amount;
            }
            $collectedByProperty[$r->property_id] = ($collectedByProperty[$r->property_id] ?? 0) + (float) $r->amount;
            if ($r->ym === $thisKey) {
                $thisMonthByProperty[$r->property_id] = ($thisMonthByProperty[$r->property_id] ?? 0) + (float) $r->amount;
            }
            $method = $r->method ?: 'other';
            $byMethod[$method] = ($byMethod[$method] ?? 0) + (float) $r->amount;
        }
        arsort($byMethod);

        $billedByMonth = array_combine($keys, $zeros);
        $billRows = $none ? collect() : DB::table('rent_bills')->whereIn('property_id', $scope)->whereNull('deleted_at')
            ->whereIn('month', $keys)->selectRaw('month, sum(total_amount) as total')->groupBy('month')->get();
        foreach ($billRows as $r) {
            $billedByMonth[$r->month] = (float) $r->total;
        }

        $pendingRows = $none ? collect() : DB::table('rent_bills')->whereIn('property_id', $scope)->whereNull('deleted_at')
            ->whereIn('status', ['pending', 'partial'])->where('due_amount', '>', 0)
            ->selectRaw('property_id, sum(due_amount) as due, count(*) as bills')->groupBy('property_id')->get()->keyBy('property_id');

        $statusRows = $none ? collect() : DB::table('rent_bills')->whereIn('property_id', $scope)->whereNull('deleted_at')->where('month', $thisKey)
            ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        // ---- beds ----
        $bedRows = $none ? collect() : DB::table('beds')->whereIn('property_id', $scope)->whereNull('deleted_at')
            ->selectRaw('property_id, status, count(*) as c')->groupBy('property_id', 'status')->get()->groupBy('property_id');

        // ---- tenants ----
        $tenantRows = $none ? collect() : DB::table('tenants')->whereIn('property_id', $scope)->whereIn('status', ['active', 'notice_period'])
            ->selectRaw('property_id, count(*) as c, sum(monthly_rent) as rent')->groupBy('property_id')->get()->keyBy('property_id');
        $moveIns = array_combine($keys, $zeros);
        $moveOuts = array_combine($keys, $zeros);
        if (!$none) {
            foreach (DB::table('tenants')->whereIn('property_id', $scope)->whereNotNull('move_in_date')->where('move_in_date', '>=', $from)
                ->selectRaw("date_format(move_in_date, '%Y-%m') as ym, count(*) as c")->groupBy('ym')->get() as $r) {
                if (isset($moveIns[$r->ym])) { $moveIns[$r->ym] = (int) $r->c; }
            }
            foreach (DB::table('tenants')->whereIn('property_id', $scope)->whereNotNull('move_out_date')->where('move_out_date', '>=', $from)
                ->selectRaw("date_format(move_out_date, '%Y-%m') as ym, count(*) as c")->groupBy('ym')->get() as $r) {
                if (isset($moveOuts[$r->ym])) { $moveOuts[$r->ym] = (int) $r->c; }
            }
        }

        // ---- leads ----
        $leadRows = $none ? collect() : DB::table('leads')->whereIn('property_id', $scope)->whereNull('deleted_at')
            ->selectRaw("property_id, count(*) as total, sum(status in ('closed_won','deal_closed')) as closed")->groupBy('property_id')->get()->keyBy('property_id');
        $leadsByMonth = array_combine($keys, $zeros);
        $leadTypes = [];
        if (!$none) {
            foreach (DB::table('leads')->whereIn('property_id', $scope)->whereNull('deleted_at')->where('created_at', '>=', $from)
                ->selectRaw("date_format(created_at, '%Y-%m') as ym, count(*) as c")->groupBy('ym')->get() as $r) {
                if (isset($leadsByMonth[$r->ym])) { $leadsByMonth[$r->ym] = (int) $r->c; }
            }
            $leadTypes = DB::table('leads')->whereIn('property_id', $scope)->whereNull('deleted_at')
                ->selectRaw('lead_type, count(*) as c')->groupBy('lead_type')->pluck('c', 'lead_type')->toArray();
        }

        // ---- credits (the owner's wallet) ----
        $credits = array_combine($keys, $zeros);
        foreach (DB::table('wallet_transactions')->where('user_id', $owner->id)->where('type', 'debit')->where('created_at', '>=', $from)
            ->selectRaw("date_format(created_at, '%Y-%m') as ym, sum(amount) as s")->groupBy('ym')->get() as $r) {
            if (isset($credits[$r->ym])) { $credits[$r->ym] = (int) $r->s; }
        }

        // ---- complaints ----
        $complaints = $none ? collect() : DB::table('complaints')->whereIn('property_id', $scope)
            ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        // ---- one row per PG ----
        $rows = $inScope->map(function ($p) use ($bedRows, $collectedByProperty, $thisMonthByProperty, $pendingRows, $leadRows, $tenantRows) {
            $b = ($bedRows[$p->id] ?? collect())->pluck('c', 'status');
            $filled = (int) ($b['occupied'] ?? 0);
            $vacant = (int) ($b['vacant'] ?? 0);
            $beds = $filled + $vacant + (int) $b->except(['occupied', 'vacant'])->sum();

            return [
                'id' => $p->id,
                'name' => $p->name,
                'area' => $p->locality?->name,
                'live' => (bool) $p->is_active,
                'beds' => $beds, 'filled' => $filled, 'vacant' => $vacant,
                'occupancy' => $beds ? (int) round($filled * 100 / $beds) : 0,
                'tenants' => (int) ($tenantRows[$p->id]->c ?? 0),
                'collected' => (float) ($collectedByProperty[$p->id] ?? 0),
                'this_month' => (float) ($thisMonthByProperty[$p->id] ?? 0),
                'pending' => (float) ($pendingRows[$p->id]->due ?? 0),
                'leads' => (int) ($leadRows[$p->id]->total ?? 0),
                'closed' => (int) ($leadRows[$p->id]->closed ?? 0),
                'views' => (int) $p->view_count,
            ];
        })->sortByDesc('collected')->values();

        $totalBeds = $rows->sum('beds');
        $filledBeds = $rows->sum('filled');
        $thisMonth = (float) ($collectedByMonth[$thisKey] ?? 0);
        $lastMonth = (float) ($collectedByMonth[$lastKey] ?? 0);
        $change = $lastMonth > 0 ? round(($thisMonth - $lastMonth) * 100 / $lastMonth) : null;

        return [
            'months' => $months,
            'propertyId' => count($scope) === 1 && $propertyId ? $propertyId : null,
            'properties' => $properties,
            'labels' => $labels,
            'collected' => array_values($collectedByMonth),
            'billed' => array_values($billedByMonth),
            'by_method' => $byMethod,
            'rows' => $rows,
            'rent_status' => ['paid' => (int) ($statusRows['paid'] ?? 0), 'partial' => (int) ($statusRows['partial'] ?? 0), 'pending' => (int) ($statusRows['pending'] ?? 0)],
            'move_ins' => array_values($moveIns),
            'move_outs' => array_values($moveOuts),
            'leads_by_month' => array_values($leadsByMonth),
            'lead_types' => ['labels' => array_map(fn ($k) => ucfirst((string) ($k ?: 'other')), array_keys($leadTypes)), 'data' => array_values($leadTypes)],
            'credits' => array_values($credits),
            'complaints' => ['open' => (int) (($complaints['open'] ?? 0) + ($complaints['assigned'] ?? 0) + ($complaints['in_progress'] ?? 0)), 'resolved' => (int) (($complaints['resolved'] ?? 0) + ($complaints['closed'] ?? 0))],
            'kpi' => [
                'this_month' => $thisMonth,
                'change' => $change,
                'period_total' => (float) array_sum($collectedByMonth),
                'pending' => (float) $rows->sum('pending'),
                'occupancy' => $totalBeds ? (int) round($filledBeds * 100 / $totalBeds) : 0,
                'filled' => $filledBeds, 'beds' => $totalBeds, 'vacant' => $rows->sum('vacant'),
                'tenants' => (int) $rows->sum('tenants'),
                'leads' => (int) $rows->sum('leads'), 'closed' => (int) $rows->sum('closed'),
                'balance' => (int) ($owner->wallet?->balance ?? 0),
                'spent' => (int) ($owner->wallet?->lifetime_spent ?? 0),
            ],
        ];
    }
}
