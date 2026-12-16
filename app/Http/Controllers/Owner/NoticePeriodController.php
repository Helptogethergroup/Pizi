<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\RentBill;
use App\Models\Tenant;
use Illuminate\Http\Request;

/**
 * Notice Period: every tenant who is leaving (when, how many days are left, whether the notice is shorter than
 * agreed, the lock-in, the deposit to return and the rent still due), with a WhatsApp to each from here.
 * A second tab lists the notice period agreed with every staying tenant.
 * notice_date is the day the tenant leaves; notice_given_on is the day they told.
 */
class NoticePeriodController extends Controller
{
    public function index(Request $request)
    {
        $this->checkAccess();
        $ids = $this->propertyIds();
        $tab = $request->query('tab') === 'terms' ? 'terms' : 'leaving';
        $propertyId = $ids->contains((int) $request->query('property')) ? (int) $request->query('property') : null;
        $q = trim((string) $request->query('q', ''));
        $today = now()->startOfDay();

        $base = fn () => Tenant::whereIn('property_id', $ids)
            ->when($propertyId, fn ($x) => $x->where('property_id', $propertyId))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', '%' . preg_replace('/\D/', '', $q) . '%')));

        // leaving: soonest first, the ones without a date at the end
        $leaving = $base()->where('status', 'notice_period')->with('property:id,name')
            ->orderByRaw('notice_date IS NULL')->orderBy('notice_date')->get();
        $due = RentBill::whereIn('tenant_id', $leaving->pluck('id'))->where('due_amount', '>', 0)
            ->selectRaw('tenant_id, SUM(due_amount) as due')->groupBy('tenant_id')->pluck('due', 'tenant_id');
        $leaving->each(function ($t) use ($today, $due) {
            $t->days_left = $t->notice_date ? (int) $today->diffInDays($t->notice_date->copy()->startOfDay(), false) : null;
            $t->notice_days_given = $t->notice_date && $t->notice_given_on ? (int) $t->notice_given_on->diffInDays($t->notice_date, false) : null;
            $t->short_notice = $t->notice_days_given !== null && (int) $t->notice_period_days > 0 && $t->notice_days_given < (int) $t->notice_period_days;
            $t->lock_end = $t->lockInEndsOn();
            $t->forfeits = $t->notice_date && $t->lock_end && (float) $t->security_deposit > 0 && $t->notice_date->lt($t->lock_end);
            $t->rent_due = (float) ($due[$t->id] ?? 0);
            $t->deposit_held = (float) ($t->security_deposit_paid ?? $t->security_deposit ?? 0);
        });

        $stats = [
            'on_notice' => $leaving->count(),
            'week' => $leaving->filter(fn ($t) => $t->days_left !== null && $t->days_left >= 0 && $t->days_left <= 7)->count(),
            'passed' => $leaving->filter(fn ($t) => $t->days_left !== null && $t->days_left < 0)->count(),
            'no_date' => $leaving->whereNull('notice_date')->count(),
            'deposit' => $leaving->reject(fn ($t) => $t->forfeits)->sum('deposit_held'),
        ];

        // the notice period agreed with each staying tenant
        $terms = $tab === 'terms'
            ? $base()->where('status', 'active')->with('property:id,name')->orderByRaw('notice_period_days IS NULL')->orderBy('name')->paginate(30)->withQueryString()
            : null;
        $staying = Tenant::whereIn('property_id', $ids)->where('status', 'active');
        $termStats = ['active' => (clone $staying)->count(), 'with' => (clone $staying)->where('notice_period_days', '>', 0)->count()];

        // tenants who can be put on notice from here (the tenant told the owner in person or on the phone)
        $activeTenants = Tenant::whereIn('property_id', $ids)->where('status', 'active')->orderBy('name')
            ->get(['id', 'name', 'phone', 'room_number', 'bed_number', 'notice_period_days']);
        $properties = Property::whereIn('id', $ids)->orderBy('name')->get(['id', 'name']);

        return view('owner.notice-period.index', compact('tab', 'leaving', 'stats', 'terms', 'termStats', 'activeTenants', 'properties', 'propertyId', 'q'));
    }

    /** The tenant told the owner they are leaving: put them on notice with their leaving date. */
    public function store(Request $request)
    {
        $this->checkAccess();
        $data = $request->validate([
            'tenant_id' => 'required|integer',
            'notice_given_on' => 'required|date|before_or_equal:today',
            'notice_date' => 'required|date|after_or_equal:notice_given_on',
            'notice_reason' => 'nullable|string|max:500',
        ], ['notice_date.after_or_equal' => 'The leaving date cannot be before the day notice was given.']);

        $tenant = Tenant::whereIn('property_id', $this->propertyIds())->where('status', 'active')->findOrFail($data['tenant_id']);
        $tenant->update([
            'status' => 'notice_period',
            'notice_given_on' => $data['notice_given_on'],
            'notice_date' => $data['notice_date'],
            'notice_reason' => $data['notice_reason'] ?? null,
        ]);

        return redirect()->route('owner.notice-period.index')->with('success', $tenant->name . ' is on notice, leaving on ' . $tenant->notice_date->format('d M Y') . '.');
    }

    /** Change the leaving date (or the day notice was given) of a tenant on notice. */
    public function update(Request $request, Tenant $tenant)
    {
        $this->own($tenant);
        abort_unless($tenant->status === 'notice_period', 404);
        $data = $request->validate([
            'notice_given_on' => 'nullable|date|before_or_equal:today',
            'notice_date' => 'required|date',
            'notice_reason' => 'nullable|string|max:500',
        ]);
        if (!empty($data['notice_given_on']) && $data['notice_date'] < $data['notice_given_on']) {
            return back()->withErrors(['notice_date' => 'The leaving date cannot be before the day notice was given.']);
        }
        $tenant->update($data);

        return back()->with('success', 'Leaving date of ' . $tenant->name . ' saved: ' . $tenant->notice_date->format('d M Y') . '.');
    }

    /** Set the notice period agreed with a tenant (in days; empty = none) and a remark. */
    public function terms(Request $request, Tenant $tenant)
    {
        $this->own($tenant);
        $data = $request->validate([
            'notice_period_days' => 'nullable|integer|min:1|max:365',
            'notice_remark' => 'nullable|string|max:255',
        ]);
        $tenant->update(['notice_period_days' => $data['notice_period_days'] ?? null, 'notice_remark' => $data['notice_remark'] ?? null]);

        return back()->with('success', 'Notice period of ' . $tenant->name . ': ' . ($tenant->noticePeriodLabel() ?? 'none') . '.');
    }

    /** The tenant is staying after all: back to active, notice cleared. */
    public function withdraw(Tenant $tenant)
    {
        $this->own($tenant);
        abort_unless($tenant->status === 'notice_period', 404);
        $tenant->update(['status' => 'active', 'notice_date' => null, 'notice_reason' => null, 'notice_given_on' => null]);

        return back()->with('success', 'Notice of ' . $tenant->name . ' taken back. The tenant stays.');
    }

    private function own(Tenant $tenant): void
    {
        $this->checkAccess();
        abort_unless($this->propertyIds()->contains((int) $tenant->property_id), 404);
    }

    private function propertyIds()
    {
        return auth()->user()->getManagedPropertyIds()->map(fn ($i) => (int) $i);
    }

    private function checkAccess(): void
    {
        abort_unless(auth()->user()->hasFeature('tenants'), 403, 'You do not have access to Tenants.');
    }
}
