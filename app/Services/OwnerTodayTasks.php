<?php

namespace App\Services;

/**
 * What needs the owner today: rent that is due, tenants on notice, lock-ins ending soon, and what is still
 * pending (KYC, police verification, open complaints, leads waiting). Used by the website dashboard and the app.
 */
class OwnerTodayTasks
{
    public function make($propertyIds, int $leadsWaiting = 0): array
    {
        $ids = collect($propertyIds)->map(fn ($i) => (int) $i)->all();
        $today = now()->startOfDay();
        $empty = ['rent' => collect(), 'rent_total' => 0, 'rent_count' => 0, 'notice' => collect(), 'lockin' => collect(), 'kyc' => 0, 'police' => 0, 'complaints' => 0, 'leads' => $leadsWaiting, 'checkins' => collect()];
        if (!$ids) {
            return $empty;
        }

        $dueQuery = \App\Models\RentBill::whereIn('property_id', $ids)->whereIn('status', ['pending', 'partial'])
            ->where('due_amount', '>', 0)->whereDate('due_date', '<=', $today)->whereHas('tenant');
        $rentTotal = (float) (clone $dueQuery)->sum('due_amount');
        $rentCount = (clone $dueQuery)->count();
        $rent = (clone $dueQuery)->with(['tenant:id,name,phone', 'property:id,name'])->orderBy('due_date')->limit(6)->get()->filter(fn ($b) => $b->tenant)->values();

        $notice = \App\Models\Tenant::whereIn('property_id', $ids)->where('status', 'notice_period')->with('property:id,name')
            ->orderBy('notice_date')->limit(6)->get()->map(function ($t) {
                $t->last_day = $t->notice_date ? $t->notice_date->copy()->addDays((int) ($t->notice_period_days ?: 30)) : null;

                return $t;
            });

        $lockin = \App\Models\Tenant::whereIn('property_id', $ids)->where('status', 'active')->whereNotNull('lock_in_months')->whereNotNull('move_in_date')
            ->with('property:id,name')->get()
            ->map(function ($t) { $t->lock_end = $t->lockInEndsOn(); return $t; })
            ->filter(fn ($t) => $t->lock_end && $t->lock_end->gte($today) && $t->lock_end->lte($today->copy()->addDays(30)))
            ->sortBy('lock_end')->take(6)->values();

        $live = \App\Models\Tenant::whereIn('property_id', $ids)->whereIn('status', ['active', 'notice_period']);

        return [
            'rent' => $rent, 'rent_total' => $rentTotal, 'rent_count' => $rentCount,
            'notice' => $notice, 'lockin' => $lockin,
            'kyc' => (clone $live)->where(fn ($q) => $q->whereNull('kyc_status')->orWhere('kyc_status', '!=', 'approved'))->count(),
            'police' => (clone $live)->where(fn ($q) => $q->whereNull('police_verification_status')->orWhere('police_verification_status', '!=', 'done'))->count(),
            'complaints' => \App\Models\Complaint::whereIn('property_id', $ids)->whereIn('status', ['open', 'assigned', 'in_progress'])->count(),
            'leads' => $leadsWaiting,
            // bookings whose check-in is in the next 3 days, or already passed
            'checkins' => \Illuminate\Support\Facades\Schema::hasTable('bookings')
                ? \App\Models\Booking::whereIn('property_id', $ids)->where('status', 'booked')
                    ->whereDate('check_in_date', '<=', $today->copy()->addDays(3))
                    ->with('property:id,name')->orderBy('check_in_date')->limit(6)->get()
                : collect(),
        ];
    }

    /**
     * One small report per property for the cards at the top: beds (all, filled, vacant), tenants, rent and deposit
     * still pending, and tenants whose KYC is not done. A few grouped queries for all properties, not one set each.
     */
    public function pgReports($propertyIds)
    {
        $ids = collect($propertyIds)->map(fn ($i) => (int) $i)->all();
        if (!$ids) {
            return collect();
        }

        $beds = \DB::table('beds')->whereIn('property_id', $ids)->whereNull('deleted_at')
            ->selectRaw('property_id, status, count(*) as c')->groupBy('property_id', 'status')->get()->groupBy('property_id');

        $tenants = \DB::table('tenants')->whereIn('property_id', $ids)->whereIn('status', ['active', 'notice_period'])
            ->selectRaw("property_id,
                count(*) as active,
                sum(status = 'notice_period') as on_notice,
                sum(coalesce(kyc_status, 'pending') <> 'approved') as kyc_pending,
                sum(case when security_deposit_paid is not null and security_deposit > security_deposit_paid then security_deposit - security_deposit_paid else 0 end) as deposit_pending")
            ->groupBy('property_id')->get()->keyBy('property_id');

        $rent = \DB::table('rent_bills')->whereIn('property_id', $ids)->whereNull('deleted_at')->whereIn('status', ['pending', 'partial'])->where('due_amount', '>', 0)
            ->selectRaw('property_id, sum(due_amount) as due, count(distinct tenant_id) as tenants')
            ->groupBy('property_id')->get()->keyBy('property_id');

        return \App\Models\Property::whereIn('id', $ids)->with('locality')->orderBy('name')->get()->map(function ($p) use ($beds, $tenants, $rent) {
            $b = ($beds[$p->id] ?? collect())->pluck('c', 'status');
            $filled = (int) ($b['occupied'] ?? 0);
            $vacant = (int) ($b['vacant'] ?? 0);
            $totalBeds = $filled + $vacant + (int) $b->except(['occupied', 'vacant'])->sum();
            $t = $tenants[$p->id] ?? null;
            $r = $rent[$p->id] ?? null;

            return [
                'property' => $p,
                'beds' => $totalBeds,
                'filled' => $filled,
                'vacant' => $vacant,
                'occupancy' => $totalBeds ? (int) round($filled * 100 / $totalBeds) : 0,
                'tenants' => (int) ($t->active ?? 0),
                'on_notice' => (int) ($t->on_notice ?? 0),
                'kyc_pending' => (int) ($t->kyc_pending ?? 0),
                'deposit_pending' => (float) ($t->deposit_pending ?? 0),
                'rent_pending' => (float) ($r->due ?? 0),
                'rent_tenants' => (int) ($r->tenants ?? 0),
            ];
        });
    }
}
