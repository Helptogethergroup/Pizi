<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Every number on the admin dashboard, worked out live from the database. Test accounts
 * (users.is_test_account) and everything that belongs to them are left out, so the numbers are
 * the real business.
 */
class AdminDashboardStats
{
    private array $testIds;
    private Carbon $monthStart;
    private Carbon $lastMonthStart;

    public function __construct()
    {
        $this->testIds = DB::table('users')->where('is_test_account', 1)->pluck('id')->all();
        $this->monthStart = now()->startOfMonth();
        $this->lastMonthStart = now()->subMonthNoOverflow()->startOfMonth();
    }

    public function all(): array
    {
        return [
            'owners' => $this->owners(),
            'properties' => $this->properties(),
            'money' => $this->money(),
            'credits' => $this->credits(),
            'leads' => $this->leads(),
            'tenants' => $this->tenants(),
            'rent' => $this->rent(),
            'team' => $this->team(),
            'packages' => $this->packages(),
            'months' => $this->months(6),
            'funnel' => $this->funnel(),
        ];
    }

    /** Short lines for the moving strip at the top of every admin page (kept for 5 minutes). */
    public static function ticker(): array
    {
        return cache()->remember('admin-dashboard-ticker', 300, function () {
            $s = new self();
            $o = $s->owners();
            $m = $s->money();
            $l = $s->leads();
            $p = $s->properties();
            $r = $s->rent();

            return [
                $l['today'] . ' new leads today',
                $o['this_month'] . ' owners joined this month',
                'Package sales this month: ' . self::inr($m['package_month']),
                $p['pending'] . ' properties waiting for verification',
                'Rent collected this month: ' . self::inr($r['collected']),
                $o['with_pg'] . ' owners have a PG listed, ' . $o['without_pg'] . ' do not yet',
            ];
        });
    }

    public static function inr($amount): string
    {
        $amount = (float) $amount;
        if ($amount >= 10000000) {
            return '₹' . rtrim(rtrim(number_format($amount / 10000000, 2), '0'), '.') . ' Cr';
        }
        if ($amount >= 100000) {
            return '₹' . rtrim(rtrim(number_format($amount / 100000, 2), '0'), '.') . ' L';
        }

        return '₹' . number_format($amount);
    }

    /** Change against last month, as a percent (null when last month was 0). */
    public static function change($now, $before): ?int
    {
        return $before > 0 ? (int) round((($now - $before) / $before) * 100) : null;
    }

    private function realOwners()
    {
        return DB::table('users')->where('role', 'owner')->whereNotIn('id', $this->testIds);
    }

    public function owners(): array
    {
        $withPg = DB::table('properties')->whereNull('deleted_at')->whereNotIn('owner_id', $this->testIds)
            ->whereIn('owner_id', $this->realOwners()->select('id'))->distinct()->count('owner_id');
        $total = $this->realOwners()->count();

        return [
            'total' => $total,
            'with_pg' => $withPg,
            'without_pg' => max(0, $total - $withPg),
            'active' => $this->realOwners()->where('is_active', 1)->count(),
            'this_month' => $this->realOwners()->where('created_at', '>=', $this->monthStart)->count(),
            'last_month' => $this->realOwners()->whereBetween('created_at', [$this->lastMonthStart, $this->monthStart])->count(),
            'logged_in_7d' => $this->realOwners()->where('last_login_at', '>=', now()->subDays(7))->count(),
        ];
    }

    private function realProperties()
    {
        return DB::table('properties')->whereNull('deleted_at')
            ->where(fn ($q) => $q->whereNull('owner_id')->orWhereNotIn('owner_id', $this->testIds));
    }

    public function properties(): array
    {
        return [
            'total' => $this->realProperties()->count(),
            'live' => $this->realProperties()->where('is_active', 1)->count(),
            'verified' => $this->realProperties()->where('is_verified', 1)->count(),
            'pending' => $this->realProperties()->where('is_verified', 0)->count(),
            'this_month' => $this->realProperties()->where('created_at', '>=', $this->monthStart)->count(),
            'last_month' => $this->realProperties()->whereBetween('created_at', [$this->lastMonthStart, $this->monthStart])->count(),
            'beds_free' => (int) $this->realProperties()->where('is_active', 1)->sum('available_rooms'),
        ];
    }

    private function paidPackages()
    {
        return DB::table('payments')->where('status', 'paid')->whereNotIn('user_id', $this->testIds);
    }

    private function paidBedPlans()
    {
        return DB::table('bed_payments')->where('status', 'paid')->whereNotIn('user_id', $this->testIds);
    }

    public function money(): array
    {
        $packageMonth = (float) $this->paidPackages()->where('created_at', '>=', $this->monthStart)->sum('amount_inr');
        $packageLast = (float) $this->paidPackages()->whereBetween('created_at', [$this->lastMonthStart, $this->monthStart])->sum('amount_inr');
        $bedMonth = (float) $this->paidBedPlans()->where('created_at', '>=', $this->monthStart)->sum('amount_inr');

        return [
            'package_total' => (float) $this->paidPackages()->sum('amount_inr'),
            'package_month' => $packageMonth,
            'package_last_month' => $packageLast,
            'purchases' => $this->paidPackages()->count(),
            'purchases_month' => $this->paidPackages()->where('created_at', '>=', $this->monthStart)->count(),
            'paying_owners' => $this->paidPackages()->distinct()->count('user_id'),
            'failed_month' => DB::table('payments')->where('status', 'failed')->where('created_at', '>=', $this->monthStart)->count(),
            'bed_total' => (float) $this->paidBedPlans()->sum('amount_inr'),
            'bed_month' => $bedMonth,
            'bed_active' => DB::table('bed_subscriptions')->where('status', 'active')->whereNotIn('user_id', $this->testIds)->count(),
            'bed_paid_beds' => (int) DB::table('bed_subscriptions')->where('status', 'active')->whereNotIn('user_id', $this->testIds)->sum('paid_beds'),
            'all_month' => $packageMonth + $bedMonth,
        ];
    }

    public function credits(): array
    {
        $unlocks = DB::table('lead_unlocks')->whereNotIn('owner_id', $this->testIds);

        return [
            'balance' => (int) DB::table('wallets')->whereNotIn('user_id', $this->testIds)->sum('balance'),
            'unlocks' => (clone $unlocks)->count(),
            'spent' => (int) (clone $unlocks)->sum('credits_spent'),
            'unlocks_month' => (clone $unlocks)->where('created_at', '>=', $this->monthStart)->count(),
        ];
    }

    public function leads(): array
    {
        $base = fn () => DB::table('leads')->whereNull('deleted_at');
        $won = $base()->whereIn('status', ['closed_won', 'deal_closed'])->count();
        $junk = $base()->where('status', 'junk')->count();
        $total = $base()->count();

        return [
            'total' => $total,
            'today' => $base()->where('created_at', '>=', now()->startOfDay())->count(),
            'this_month' => $base()->where('created_at', '>=', $this->monthStart)->count(),
            'last_month' => $base()->whereBetween('created_at', [$this->lastMonthStart, $this->monthStart])->count(),
            'new' => $base()->whereIn('status', ['new', 'new_lead'])->count(),
            'won' => $won,
            'junk' => $junk,
            // won out of the leads that were real (not junk)
            'conversion' => ($total - $junk) > 0 ? round($won / ($total - $junk) * 100, 1) : 0,
            'by_status' => $base()->selectRaw('status, COUNT(*) as total')->groupBy('status')->orderByDesc('total')->pluck('total', 'status')->all(),
            'by_source' => $base()->where('created_at', '>=', $this->monthStart)->selectRaw("COALESCE(NULLIF(source, ''), 'other') as source, COUNT(*) as total")->groupBy('source')->orderByDesc('total')->limit(6)->pluck('total', 'source')->all(),
        ];
    }

    public function tenants(): array
    {
        $base = fn () => DB::table('tenants')->whereNotIn('owner_id', $this->testIds);

        return [
            'active' => $base()->where('status', 'active')->count(),
            'notice' => $base()->where('status', 'notice_period')->count(),
            'kyc_pending' => $base()->whereIn('status', ['active', 'notice_period'])->whereIn('kyc_status', ['pending', 'submitted'])->count(),
            'this_month' => $base()->where('created_at', '>=', $this->monthStart)->count(),
            'owners_using' => $base()->whereIn('status', ['active', 'notice_period'])->distinct()->count('owner_id'),
        ];
    }

    public function rent(): array
    {
        $bills = DB::table('rent_bills')->whereNull('deleted_at')->where('month', now()->format('Y-m'))
            ->where('status', '!=', 'cancelled')->whereNotIn('owner_id', $this->testIds);

        return [
            'month_label' => now()->format('F'),
            'billed' => (float) (clone $bills)->sum('total_amount'),
            'collected' => (float) (clone $bills)->sum('paid_amount'),
            'due' => (float) (clone $bills)->sum('due_amount'),
            'bills' => (clone $bills)->count(),
            'overdue' => DB::table('rent_bills')->whereNull('deleted_at')->where('status', 'overdue')->whereNotIn('owner_id', $this->testIds)->count(),
        ];
    }

    public function team(): array
    {
        $count = fn ($role) => DB::table('users')->where('role', $role)->where('is_active', 1)->whereNotIn('id', $this->testIds)->count();

        return [
            'telecallers' => $count('telecaller'),
            'field' => $count('field_executive'),
            'pg_managers' => $count('pg_manager'),
            'seo' => $count('seo_manager'),
        ];
    }

    /** Each credit package: how many were bought, by how many owners, for how much. */
    public function packages(): array
    {
        $sales = $this->paidPackages()->selectRaw('credit_package_id, COUNT(*) as buys, COUNT(DISTINCT user_id) as owners, SUM(amount_inr) as revenue, MAX(created_at) as last_at')
            ->groupBy('credit_package_id');

        $rows = DB::table('credit_packages as cp')
            ->leftJoinSub($sales, 's', 's.credit_package_id', '=', 'cp.id')
            ->select('cp.id', 'cp.name', 'cp.price_inr', 'cp.credits', 'cp.bonus_credits', 'cp.is_active', 'cp.is_popular',
                DB::raw('COALESCE(s.buys, 0) as buys'), DB::raw('COALESCE(s.owners, 0) as owners'),
                DB::raw('COALESCE(s.revenue, 0) as revenue'), 's.last_at')
            ->orderByDesc('revenue')->orderBy('cp.display_order')
            ->get();

        // payments with no package (custom amounts, or a package that was deleted)
        $other = $this->paidPackages()->where(fn ($q) => $q->whereNull('credit_package_id')->orWhereNotIn('credit_package_id', DB::table('credit_packages')->select('id')))
            ->selectRaw('COUNT(*) as buys, COUNT(DISTINCT user_id) as owners, COALESCE(SUM(amount_inr), 0) as revenue, MAX(created_at) as last_at')->first();
        if ($other && $other->buys > 0) {
            $rows->push((object) ['id' => null, 'name' => 'Other / custom payments', 'price_inr' => 0, 'credits' => 0, 'bonus_credits' => 0,
                'is_active' => true, 'is_popular' => false, 'buys' => $other->buys, 'owners' => $other->owners, 'revenue' => $other->revenue, 'last_at' => $other->last_at]);
        }

        $total = max(1, (float) $rows->sum('revenue'));

        return $rows->map(fn ($p) => [
            'name' => $p->name,
            'price' => (float) $p->price_inr,
            'credits' => (int) $p->credits + (int) $p->bonus_credits,
            'active' => (bool) $p->is_active,
            'popular' => (bool) $p->is_popular,
            'buys' => (int) $p->buys,
            'owners' => (int) $p->owners,
            'revenue' => (float) $p->revenue,
            'share' => round((float) $p->revenue / $total * 100),
            'last_at' => $p->last_at ? Carbon::parse($p->last_at) : null,
        ])->all();
    }

    /** The last $count months: money in, new owners, new properties, new leads. */
    public function months(int $count): array
    {
        $from = now()->subMonthsNoOverflow($count - 1)->startOfMonth();
        $key = "DATE_FORMAT(created_at, '%Y-%m')";

        $pkg = $this->paidPackages()->where('created_at', '>=', $from)->selectRaw("$key as m, SUM(amount_inr) as v")->groupBy('m')->pluck('v', 'm');
        $bed = $this->paidBedPlans()->where('created_at', '>=', $from)->selectRaw("$key as m, SUM(amount_inr) as v")->groupBy('m')->pluck('v', 'm');
        $own = $this->realOwners()->where('created_at', '>=', $from)->selectRaw("$key as m, COUNT(*) as v")->groupBy('m')->pluck('v', 'm');
        $prop = $this->realProperties()->where('created_at', '>=', $from)->selectRaw("$key as m, COUNT(*) as v")->groupBy('m')->pluck('v', 'm');
        $lead = DB::table('leads')->whereNull('deleted_at')->where('created_at', '>=', $from)->selectRaw("$key as m, COUNT(*) as v")->groupBy('m')->pluck('v', 'm');

        $out = [];
        for ($i = 0; $i < $count; $i++) {
            $d = $from->copy()->addMonthsNoOverflow($i);
            $m = $d->format('Y-m');
            $out[] = [
                'label' => $d->format('M'),
                'year' => $d->format('Y'),
                'money' => (float) ($pkg[$m] ?? 0) + (float) ($bed[$m] ?? 0),
                'package' => (float) ($pkg[$m] ?? 0),
                'bed' => (float) ($bed[$m] ?? 0),
                'owners' => (int) ($own[$m] ?? 0),
                'properties' => (int) ($prop[$m] ?? 0),
                'leads' => (int) ($lead[$m] ?? 0),
            ];
        }

        return $out;
    }

    /** How far owners have come: joined, listed a PG, PG live, bought a package, run tenants on Pizi. */
    public function funnel(): array
    {
        $ownerIds = $this->realOwners()->select('id');
        $total = $this->realOwners()->count();
        $steps = [
            ['Joined Pizi', $total],
            ['Listed a PG', DB::table('properties')->whereNull('deleted_at')->whereIn('owner_id', $ownerIds)->distinct()->count('owner_id')],
            ['PG is live', DB::table('properties')->whereNull('deleted_at')->where('is_active', 1)->whereIn('owner_id', $ownerIds)->distinct()->count('owner_id')],
            ['Bought a package', $this->paidPackages()->whereIn('user_id', $ownerIds)->distinct()->count('user_id')],
            ['Manage tenants on Pizi', DB::table('tenants')->whereIn('owner_id', $ownerIds)->distinct()->count('owner_id')],
        ];

        return array_map(fn ($s) => ['label' => $s[0], 'value' => (int) $s[1], 'pct' => $total > 0 ? round($s[1] / $total * 100) : 0], $steps);
    }
}
