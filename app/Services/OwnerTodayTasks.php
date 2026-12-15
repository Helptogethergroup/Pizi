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
        $empty = ['rent' => collect(), 'rent_total' => 0, 'rent_count' => 0, 'notice' => collect(), 'lockin' => collect(), 'kyc' => 0, 'police' => 0, 'complaints' => 0, 'leads' => $leadsWaiting];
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
        ];
    }
}
