<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * One row per owner: their PGs, the packages they bought, credits, leads opened, tenants on Pizi,
 * bed plan and last login. Used by the admin dashboard and the full owner report (with CSV).
 */
class OwnerReport
{
    public const SEGMENTS = [
        'all' => 'All owners',
        'with_pg' => 'With a PG',
        'without_pg' => 'Without a PG',
        'paid' => 'Bought a package',
        'unpaid' => 'Never bought',
        'tenants' => 'Manage tenants',
        'inactive' => 'Not logged in for 30 days',
    ];

    public const SORTS = [
        'newest' => 'Newest first',
        'spent' => 'Spent the most',
        'properties' => 'Most PGs',
        'login' => 'Last login',
        'name' => 'Name A-Z',
    ];

    public static function query(array $filters = []): Builder
    {
        $props = DB::table('properties')->whereNull('deleted_at')
            ->selectRaw('owner_id, COUNT(*) as pg_total, SUM(is_active = 1) as pg_live, SUM(is_verified = 0) as pg_pending, MIN(city_id) as city_id')
            ->groupBy('owner_id');
        $pays = DB::table('payments')->where('status', 'paid')
            ->selectRaw('user_id, COUNT(*) as buys, SUM(amount_inr) as spent, MAX(created_at) as last_paid_at')
            ->groupBy('user_id');
        $unlocks = DB::table('lead_unlocks')
            ->selectRaw('owner_id, COUNT(*) as unlocks, SUM(credits_spent) as credits_used')
            ->groupBy('owner_id');
        $tenants = DB::table('tenants')
            ->selectRaw("owner_id, SUM(status IN ('active', 'notice_period')) as tenants_now, COUNT(*) as tenants_all")
            ->groupBy('owner_id');
        $beds = DB::table('bed_subscriptions')->where('status', 'active')
            ->selectRaw('user_id, SUM(paid_beds) as paid_beds')
            ->groupBy('user_id');
        $lastPackage = DB::table('payments as py')
            ->join('credit_packages as cp', 'cp.id', '=', 'py.credit_package_id')
            ->whereColumn('py.user_id', 'u.id')->where('py.status', 'paid')
            ->orderByDesc('py.id')->limit(1)->select('cp.name');

        $q = DB::table('users as u')
            ->where('u.role', 'owner')
            ->leftJoinSub($props, 'p', 'p.owner_id', '=', 'u.id')
            ->leftJoinSub($pays, 'pay', 'pay.user_id', '=', 'u.id')
            ->leftJoinSub($unlocks, 'lu', 'lu.owner_id', '=', 'u.id')
            ->leftJoinSub($tenants, 't', 't.owner_id', '=', 'u.id')
            ->leftJoinSub($beds, 'b', 'b.user_id', '=', 'u.id')
            ->leftJoin('wallets as w', 'w.user_id', '=', 'u.id')
            ->leftJoin('cities as c', 'c.id', '=', 'p.city_id')
            ->select([
                'u.id', 'u.name', 'u.phone', 'u.email', 'u.created_at', 'u.last_login_at', 'u.is_active', 'u.is_test_account',
                DB::raw('COALESCE(p.pg_total, 0) as pg_total'),
                DB::raw('COALESCE(p.pg_live, 0) as pg_live'),
                DB::raw('COALESCE(p.pg_pending, 0) as pg_pending'),
                'c.name as city',
                DB::raw('COALESCE(pay.buys, 0) as buys'),
                DB::raw('COALESCE(pay.spent, 0) as spent'),
                'pay.last_paid_at',
                DB::raw('COALESCE(w.balance, 0) as credits'),
                DB::raw('COALESCE(lu.unlocks, 0) as unlocks'),
                DB::raw('COALESCE(lu.credits_used, 0) as credits_used'),
                DB::raw('COALESCE(t.tenants_now, 0) as tenants_now'),
                DB::raw('COALESCE(b.paid_beds, 0) as paid_beds'),
            ])
            ->selectSub($lastPackage, 'last_package');

        if (empty($filters['include_test'])) {
            $q->where(fn ($w) => $w->whereNull('u.is_test_account')->orWhere('u.is_test_account', 0));
        }

        if (!empty($filters['q'])) {
            $term = '%' . trim($filters['q']) . '%';
            $q->where(fn ($w) => $w->where('u.name', 'like', $term)->orWhere('u.phone', 'like', $term)->orWhere('u.email', 'like', $term));
        }

        match ($filters['segment'] ?? 'all') {
            'with_pg' => $q->where('p.pg_total', '>', 0),
            'without_pg' => $q->whereNull('p.pg_total'),
            'paid' => $q->where('pay.buys', '>', 0),
            'unpaid' => $q->whereNull('pay.buys'),
            'tenants' => $q->where('t.tenants_now', '>', 0),
            'inactive' => $q->where(fn ($w) => $w->whereNull('u.last_login_at')->orWhere('u.last_login_at', '<', now()->subDays(30))),
            default => null,
        };

        match ($filters['sort'] ?? 'newest') {
            'spent' => $q->orderByDesc('spent')->orderByDesc('u.id'),
            'properties' => $q->orderByDesc('pg_total')->orderByDesc('u.id'),
            'login' => $q->orderByRaw('u.last_login_at IS NULL')->orderByDesc('u.last_login_at')->orderByDesc('u.id'),
            'name' => $q->orderBy('u.name')->orderBy('u.id'),
            default => $q->orderByDesc('u.created_at')->orderByDesc('u.id'),
        };

        return $q;
    }

    /** How many owners fall in each segment (for the filter tabs). */
    public static function segmentCounts(bool $includeTest = false): array
    {
        $out = [];
        foreach (array_keys(self::SEGMENTS) as $segment) {
            $out[$segment] = DB::query()->fromSub(self::query(['segment' => $segment, 'include_test' => $includeTest])->reorder(), 'x')->count();
        }

        return $out;
    }
}
