<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\OwnerProspect;
use App\Models\Payment;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The admin "Work queue": leads nobody has called yet, PGs waiting for
 * verification, and owners worth a call (no PG yet, credits running out,
 * payment not finished, paid but gone quiet). Test accounts are left out.
 */
class AdminWorkQueue
{
    public const AGES = [
        'all' => 'Any age',
        'today' => 'Under 1 day',
        '1_3' => '1 to 3 days',
        '3_7' => '3 to 7 days',
        '7plus' => 'Over 7 days',
    ];

    public const PROPERTY_FILTERS = [
        'all' => 'All waiting',
        'ready' => 'Ready to verify',
        'missing' => 'Missing details',
        'hidden' => 'Hidden from site',
    ];

    public const OWNER_LISTS = [
        'no_pg' => 'Joined, no PG yet',
        'low_credits' => 'Credits running out',
        'unpaid' => 'Payment not finished',
        'quiet' => 'Paid, gone quiet',
    ];

    public const MIN_PHOTOS = 3;

    /** owners who joined in this many days count for "no PG yet" */
    public const NO_PG_DAYS = 90;

    /** unfinished checkouts from the last this many days */
    public const UNPAID_DAYS = 30;

    /** no login for this many days = gone quiet */
    public const QUIET_DAYS = 30;

    private const CLOSED = ['closed_won', 'closed_lost', 'deal_closed', 'junk'];

    // ---------------------------------------------------------------- leads

    /** New leads nobody has called or touched yet. */
    public static function untouched(): Builder
    {
        return Lead::query()
            ->whereIn('leads.status', ['new', 'new_lead'])
            ->whereNull('leads.call_status')
            ->whereNull('leads.called_at')
            ->whereNull('leads.last_contacted_at');
    }

    /** Applies the age and "who has it" filters from the page. */
    public static function filterLeads(Builder $q, string $age, string $who): Builder
    {
        $now = now();
        match ($age) {
            'today' => $q->where('leads.created_at', '>=', $now->copy()->subDay()),
            '1_3' => $q->where('leads.created_at', '<', $now->copy()->subDay())->where('leads.created_at', '>=', $now->copy()->subDays(3)),
            '3_7' => $q->where('leads.created_at', '<', $now->copy()->subDays(3))->where('leads.created_at', '>=', $now->copy()->subDays(7)),
            '7plus' => $q->where('leads.created_at', '<', $now->copy()->subDays(7)),
            default => null,
        };

        if ($who === 'nobody') {
            $q->whereNull('leads.assigned_telecaller_id');
        } elseif (ctype_digit($who)) {
            $q->where('leads.assigned_telecaller_id', (int) $who);
        }

        return $q;
    }

    public static function leadAges(): array
    {
        $now = now();
        $d1 = $now->copy()->subDay();
        $d3 = $now->copy()->subDays(3);
        $d7 = $now->copy()->subDays(7);

        $row = self::untouched()
            ->selectRaw('COUNT(*) AS total,
                COALESCE(SUM(leads.created_at >= ?), 0) AS today,
                COALESCE(SUM(leads.created_at < ? AND leads.created_at >= ?), 0) AS d1_3,
                COALESCE(SUM(leads.created_at < ? AND leads.created_at >= ?), 0) AS d3_7,
                COALESCE(SUM(leads.created_at < ?), 0) AS d7plus,
                COALESCE(SUM(leads.assigned_telecaller_id IS NULL), 0) AS nobody',
                [$d1, $d1, $d3, $d3, $d7, $d7])
            ->toBase()->first();

        return [
            'total' => (int) $row->total,
            'today' => (int) $row->today,
            '1_3' => (int) $row->d1_3,
            '3_7' => (int) $row->d3_7,
            '7plus' => (int) $row->d7plus,
            'nobody' => (int) $row->nobody,
            'over_3_days' => (int) $row->d3_7 + (int) $row->d7plus,
        ];
    }

    public static function activeTelecallers()
    {
        return User::where('role', 'telecaller')->where('is_active', 1)->orderBy('name')
            ->get(['id', 'name', 'phone', 'lead_specialization', 'daily_call_target']);
    }

    /** One row per active telecaller: what is waiting with them and what they did today. */
    public static function telecallerRows($telecallers): array
    {
        $ids = $telecallers->pluck('id')->all();
        if (!$ids) {
            return [];
        }

        $waiting = self::untouched()->whereIn('leads.assigned_telecaller_id', $ids)
            ->groupBy('leads.assigned_telecaller_id')
            ->selectRaw('leads.assigned_telecaller_id AS tc, COUNT(*) AS c, MIN(leads.created_at) AS oldest')
            ->toBase()->get()->keyBy('tc');

        $callsToday = Lead::whereIn('assigned_telecaller_id', $ids)->where('called_at', '>=', today())
            ->groupBy('assigned_telecaller_id')->selectRaw('assigned_telecaller_id AS tc, COUNT(*) AS c')
            ->toBase()->pluck('c', 'tc');

        $updatedToday = DB::table('lead_status_logs')->whereIn('changed_by_user_id', $ids)->where('created_at', '>=', today())
            ->groupBy('changed_by_user_id')->selectRaw('changed_by_user_id AS tc, COUNT(DISTINCT lead_id) AS c')
            ->pluck('c', 'tc');

        $followUps = Lead::whereIn('assigned_telecaller_id', $ids)->whereNotNull('next_follow_up_at')
            ->where('next_follow_up_at', '<', now())->whereNotIn('status', self::CLOSED)
            ->groupBy('assigned_telecaller_id')->selectRaw('assigned_telecaller_id AS tc, COUNT(*) AS c')
            ->toBase()->pluck('c', 'tc');

        $wonMonth = DB::table('lead_status_logs')->whereIn('changed_by_user_id', $ids)->where('field', 'status')
            ->whereIn('new_value', ['closed_won', 'deal_closed'])->where('created_at', '>=', now()->startOfMonth())
            ->groupBy('changed_by_user_id')->selectRaw('changed_by_user_id AS tc, COUNT(DISTINCT lead_id) AS c')
            ->pluck('c', 'tc');

        $defaultTarget = (int) config('telecaller.default_daily_call_target', 20);

        return $telecallers->map(fn (User $tc) => [
            'user' => $tc,
            'handles' => match ($tc->lead_specialization) { 'tenant' => 'Tenant leads', 'owner' => 'Owner leads', default => 'All leads' },
            'waiting' => (int) ($waiting[$tc->id]->c ?? 0),
            'oldest' => isset($waiting[$tc->id]) ? \Carbon\Carbon::parse($waiting[$tc->id]->oldest) : null,
            'calls_today' => (int) ($callsToday[$tc->id] ?? 0),
            'target' => (int) ($tc->daily_call_target ?: $defaultTarget),
            'updated_today' => (int) ($updatedToday[$tc->id] ?? 0),
            'follow_ups' => (int) ($followUps[$tc->id] ?? 0),
            'won_month' => (int) ($wonMonth[$tc->id] ?? 0),
        ])->all();
    }

    public static function overdueFollowUps(): int
    {
        return Lead::whereNotNull('next_follow_up_at')->where('next_follow_up_at', '<', now())
            ->whereNotIn('status', self::CLOSED)->count();
    }

    // ----------------------------------------------------------- properties

    private static function photoSql(): string
    {
        return "(COALESCE(pi.photo_count, 0) + (properties.cover_image IS NOT NULL AND properties.cover_image <> ''))";
    }

    private static function readySql(): string
    {
        return self::photoSql() . ' >= ' . self::MIN_PHOTOS . "
            AND properties.rent_min > 0
            AND properties.address_line IS NOT NULL AND properties.address_line <> ''
            AND properties.latitude IS NOT NULL AND properties.longitude IS NOT NULL";
    }

    /** PGs not verified yet (test owners left out), with their photo count joined in. */
    private static function waitingBase(): Builder
    {
        return Property::query()
            ->where('properties.is_verified', 0)
            ->where(fn ($q) => $q->whereNull('properties.owner_id')
                ->orWhereNotIn('properties.owner_id', fn ($s) => $s->select('id')->from('users')->where('is_test_account', 1)))
            ->leftJoinSub(
                DB::table('property_images')->selectRaw('property_id, COUNT(*) AS photo_count')->groupBy('property_id'),
                'pi', 'pi.property_id', '=', 'properties.id'
            );
    }

    public static function waitingProperties(string $filter): Builder
    {
        $q = self::waitingBase()
            ->select('properties.*')
            ->selectRaw(self::photoSql() . ' AS photos')
            ->with(['owner:id,name,phone,email', 'city:id,name', 'locality:id,name']);

        match ($filter) {
            'ready' => $q->whereRaw(self::readySql()),
            'missing' => $q->whereRaw('NOT (' . self::readySql() . ')'),
            'hidden' => $q->where('properties.is_active', 0),
            default => null,
        };

        return $q->orderBy('properties.created_at')->orderBy('properties.id');
    }

    public static function propertyCounts(): array
    {
        $row = self::waitingBase()
            ->selectRaw('COUNT(*) AS total, COALESCE(SUM(' . self::readySql() . '), 0) AS ready,
                COALESCE(SUM(properties.is_active = 0), 0) AS hidden, MIN(properties.created_at) AS oldest')
            ->toBase()->first();

        $total = (int) $row->total;
        $ready = (int) $row->ready;

        return [
            'all' => $total,
            'ready' => $ready,
            'missing' => $total - $ready,
            'hidden' => (int) $row->hidden,
            'oldest' => $row->oldest ? \Carbon\Carbon::parse($row->oldest) : null,
        ];
    }

    /** What a PG still needs before it is worth verifying. */
    public static function propertyChecks(Property $p): array
    {
        $photos = (int) ($p->photos ?? 0);
        $about = trim(strip_tags((string) $p->description));

        return [
            'photos' => ['label' => "Photos {$photos}/" . self::MIN_PHOTOS, 'ok' => $photos >= self::MIN_PHOTOS, 'ask' => 'at least ' . self::MIN_PHOTOS . ' clear photos'],
            'rent' => ['label' => 'Rent', 'ok' => (float) $p->rent_min > 0, 'ask' => 'the monthly rent'],
            'address' => ['label' => 'Address', 'ok' => trim((string) $p->address_line) !== '', 'ask' => 'the full address'],
            'map' => ['label' => 'Map pin', 'ok' => $p->latitude !== null && $p->longitude !== null, 'ask' => 'the location pin on the map'],
            'about' => ['label' => 'About', 'ok' => mb_strlen($about) >= 40, 'ask' => 'a few lines about the PG', 'soft' => true],
        ];
    }

    // --------------------------------------------------------------- owners

    private static function realOwners(): Builder
    {
        return User::query()
            ->where('users.role', 'owner')
            ->where('users.is_active', 1)
            ->where(fn ($q) => $q->where('users.is_test_account', 0)->orWhereNull('users.is_test_account'));
    }

    /** Credits an owner usually spends to open one lead (for "enough for N leads"). */
    public static function creditsPerLead(): float
    {
        return Cache::remember('admin-wq-credits-per-lead', 3600, function () {
            $avg = (float) DB::table('lead_unlocks')->where('credits_spent', '>', 0)->avg('credits_spent');
            return $avg > 0 ? round($avg, 1) : 20.0;
        });
    }

    /** Below this many credits an owner can open fewer than two leads. */
    public static function lowCreditLine(): int
    {
        return (int) ceil(self::creditsPerLead() * 2);
    }

    public static function ownerList(string $list): Builder
    {
        $paid = fn ($s) => $s->selectRaw('1')->from('payments')->whereColumn('payments.user_id', 'users.id')->where('payments.status', 'paid');

        $q = self::realOwners()
            ->leftJoin('wallets', 'wallets.user_id', '=', 'users.id')
            ->select('users.id', 'users.name', 'users.phone', 'users.email', 'users.created_at', 'users.last_login_at')
            ->selectRaw('COALESCE(wallets.balance, 0) AS balance')
            ->selectRaw('(SELECT COUNT(*) FROM properties p WHERE p.owner_id = users.id AND p.deleted_at IS NULL) AS pg_count')
            ->selectRaw("(SELECT COALESCE(SUM(amount_inr), 0) FROM payments WHERE payments.user_id = users.id AND payments.status = 'paid') AS paid_total")
            ->selectRaw("(SELECT MAX(created_at) FROM payments WHERE payments.user_id = users.id AND payments.status = 'paid') AS last_paid_at");

        switch ($list) {
            case 'low_credits':
                $q->where(DB::raw('COALESCE(wallets.balance, 0)'), '<', self::lowCreditLine())
                    ->where(fn ($w) => $w->whereExists($paid)
                        ->orWhereExists(fn ($s) => $s->selectRaw('1')->from('lead_unlocks')->whereColumn('lead_unlocks.owner_id', 'users.id')))
                    ->orderBy('balance')->orderByDesc('users.id');
                break;

            case 'unpaid':
                $since = now()->subDays(self::UNPAID_DAYS);
                $q->whereExists(fn ($s) => $s->selectRaw('1')->from('payments as o')
                        ->whereColumn('o.user_id', 'users.id')->where('o.status', 'created')->where('o.created_at', '>=', $since)
                        ->whereNotExists(fn ($p) => $p->selectRaw('1')->from('payments as p2')
                            ->whereColumn('p2.user_id', 'o.user_id')->where('p2.status', 'paid')->whereColumn('p2.created_at', '>=', 'o.created_at')))
                    ->selectRaw("(SELECT MAX(created_at) FROM payments o WHERE o.user_id = users.id AND o.status = 'created') AS open_order_at")
                    ->orderByDesc('open_order_at')->orderByDesc('users.id');
                break;

            case 'quiet':
                $q->whereExists($paid)
                    ->where(fn ($w) => $w->whereNull('users.last_login_at')->orWhere('users.last_login_at', '<', now()->subDays(self::QUIET_DAYS)))
                    ->orderByDesc('paid_total')->orderByDesc('users.id');
                break;

            default: // no_pg
                $q->whereNotExists(fn ($s) => $s->selectRaw('1')->from('properties as p')->whereColumn('p.owner_id', 'users.id')->whereNull('p.deleted_at'))
                    ->where('users.created_at', '>=', now()->subDays(self::NO_PG_DAYS))
                    ->orderByDesc('users.created_at')->orderByDesc('users.id');
        }

        return $q;
    }

    public static function ownerCounts(): array
    {
        // one owner can be in two lists, so the total counts each owner once
        $out = [];
        $everyone = [];
        foreach (array_keys(self::OWNER_LISTS) as $list) {
            $ids = self::ownerList($list)->toBase()->pluck('id')->all();
            $out[$list] = count($ids);
            $everyone = array_merge($everyone, $ids);
        }
        $out['total'] = count(array_unique($everyone));

        return $out;
    }

    /** Extra facts for one page of owners: the unfinished order and who is already calling them. */
    public static function ownerExtras(array $ownerIds): array
    {
        if (!$ownerIds) {
            return ['orders' => [], 'prospects' => []];
        }

        $orders = Payment::with('package:id,name')
            ->whereIn('user_id', $ownerIds)->where('status', 'created')
            ->where('created_at', '>=', now()->subDays(self::UNPAID_DAYS))
            ->orderByDesc('created_at')->get()->unique('user_id')->keyBy('user_id');

        $prospects = OwnerProspect::with('telecaller:id,name')
            ->whereIn('linked_owner_user_id', $ownerIds)
            ->orderByDesc('id')->get()->unique('linked_owner_user_id')->keyBy('linked_owner_user_id');

        return ['orders' => $orders, 'prospects' => $prospects];
    }

    // -------------------------------------------------------------- summary

    /** Small numbers for the dashboard and the menu badge, kept 2 minutes. */
    public static function summary(): array
    {
        return Cache::remember('admin-work-queue-summary', 120, function () {
            $ages = self::leadAges();
            $props = self::propertyCounts();
            $owners = self::ownerCounts();

            return [
                'leads_untouched' => $ages['total'],
                'leads_over_3_days' => $ages['over_3_days'],
                'leads_nobody' => $ages['nobody'],
                'follow_ups_overdue' => self::overdueFollowUps(),
                'props_waiting' => $props['all'],
                'props_ready' => $props['ready'],
                'props_oldest' => $props['oldest']?->toIso8601String(),
                'owners' => $owners,
            ];
        });
    }

    public static function forgetSummary(): void
    {
        Cache::forget('admin-work-queue-summary');
        Cache::forget('admin-dashboard-ticker');
    }

    // --------------------------------------------------------------- helpers

    /** Phone in the form wa.me wants (91XXXXXXXXXX), or null. */
    public static function waNumber(?string $phone): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($d) === 10) {
            return '91' . $d;
        }
        if (strlen($d) === 11 && $d[0] === '0') {
            return '91' . substr($d, 1);
        }
        if (strlen($d) === 12 && str_starts_with($d, '91')) {
            return $d;
        }

        return strlen($d) >= 10 ? $d : null;
    }

    public static function waLink(?string $phone, string $text): ?string
    {
        $n = self::waNumber($phone);

        return $n ? 'https://wa.me/' . $n . '?text=' . rawurlencode($text) : null;
    }
}
