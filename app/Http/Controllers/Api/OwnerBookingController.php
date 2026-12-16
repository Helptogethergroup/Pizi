<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bed;
use App\Models\Booking;
use App\Models\Property;
use App\Models\RentBill;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * The owner app's Bookings and Notice Period, the same as the website pages.
 * Bookings: a tenant books a bed now (the bed is kept as reserved) and checks in later; check-in is the app's
 * Add Tenant with booking_id (OwnerController::tenantStore closes the booking).
 * Notice Period: tenants who are leaving, and the notice period agreed with every staying tenant.
 */
class OwnerBookingController extends Controller
{
    // ── Bookings ─────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $ids = $this->propertyIds($request);
        $status = in_array($request->query('status'), ['booked', 'checked_in', 'cancelled', 'all'], true) ? $request->query('status') : 'booked';
        $pg = in_array((int) $request->query('pg'), $ids, true) ? (int) $request->query('pg') : null;
        $scope = fn () => Booking::whereIn('property_id', $ids)->when($pg, fn ($x) => $x->where('property_id', $pg));
        $today = now()->startOfDay();

        $rows = $scope()->with(['property:id,name', 'bed.room:id,room_number'])
            ->when($status !== 'all', fn ($x) => $x->where('status', $status))
            ->when($status === 'booked', fn ($x) => $x->orderBy('check_in_date'), fn ($x) => $x->latest())
            ->limit(200)->get();

        return $this->ok([
            'stats' => [
                'upcoming' => $scope()->where('status', 'booked')->count(),
                'week' => $scope()->where('status', 'booked')->whereBetween('check_in_date', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()])->count(),
                'late' => $scope()->where('status', 'booked')->whereDate('check_in_date', '<', $today)->count(),
                'paid' => (float) $scope()->where('status', 'booked')->sum('amount_paid'),
            ],
            'bookings' => $rows->map(fn ($b) => $this->row($b))->values(),
            'pgs' => Property::whereIn('id', $ids)->orderBy('name')->get(['id', 'name']),
            'methods' => Booking::METHODS,
            'paid_for' => Booking::PAID_FOR,
        ]);
    }

    public function show(Request $request, $id)
    {
        $b = $this->booking($request, $id);

        return $b ? $this->ok($this->row($b->load(['property:id,name', 'bed.room:id,room_number']))) : $this->notFound();
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        if (!is_array($data)) {
            return $data;
        }
        try {
            $b = DB::transaction(function () use ($data, $request) {
                $this->holdBed($data['bed_id'] ?? null, (int) $data['property_id']);

                return Booking::create($data + ['owner_id' => $this->ownerId($request), 'created_by' => $request->user()->id, 'status' => 'booked']);
            });
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage(), ['bed_id' => [$e->getMessage()]]);
        }

        return $this->ok($this->row($b->load(['property:id,name', 'bed.room:id,room_number'])));
    }

    public function update(Request $request, $id)
    {
        $b = $this->booking($request, $id);
        if (!$b) {
            return $this->notFound();
        }
        if ($b->status !== 'booked') {
            return $this->fail('Only a booking that is still waiting can be changed.');
        }
        $data = $this->validated($request);
        if (!is_array($data)) {
            return $data;
        }
        try {
            DB::transaction(function () use ($b, $data) {
                if ((int) ($data['bed_id'] ?? 0) !== (int) $b->bed_id) {
                    $this->releaseBed($b);
                    $this->holdBed($data['bed_id'] ?? null, (int) $data['property_id']);
                }
                $b->update($data);
            });
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage(), ['bed_id' => [$e->getMessage()]]);
        }

        return $this->ok($this->row($b->fresh()->load(['property:id,name', 'bed.room:id,room_number'])));
    }

    public function cancel(Request $request, $id)
    {
        $b = $this->booking($request, $id);
        if (!$b) {
            return $this->notFound();
        }
        if ($b->status !== 'booked') {
            return $this->fail('This booking is not waiting any more.');
        }
        $v = validator($request->all(), [
            'cancel_reason' => 'nullable|string|max:500',
            'refund_amount' => 'nullable|numeric|min:0|max:' . max(0, (float) $b->amount_paid),
        ]);
        if ($v->fails()) {
            return $this->fail($v->errors()->first(), $v->errors()->toArray());
        }
        DB::transaction(function () use ($b, $v) {
            $this->releaseBed($b);
            $b->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => $v->validated()['cancel_reason'] ?? null, 'refund_amount' => $v->validated()['refund_amount'] ?? null]);
        });

        return $this->ok(['message' => 'Booking cancelled.']);
    }

    // ── Notice Period ────────────────────────────────────────────────

    public function notices(Request $request)
    {
        $ids = $this->propertyIds($request);
        $pg = in_array((int) $request->query('pg'), $ids, true) ? (int) $request->query('pg') : null;
        $today = now()->startOfDay();

        $leaving = Tenant::whereIn('property_id', $ids)->where('status', 'notice_period')->when($pg, fn ($x) => $x->where('property_id', $pg))
            ->with('property:id,name')->orderByRaw('notice_date IS NULL')->orderBy('notice_date')->get();
        $due = RentBill::whereIn('tenant_id', $leaving->pluck('id'))->where('due_amount', '>', 0)
            ->selectRaw('tenant_id, SUM(due_amount) as due')->groupBy('tenant_id')->pluck('due', 'tenant_id');

        $rows = $leaving->map(function ($t) use ($today, $due) {
            $daysLeft = $t->notice_date ? (int) $today->diffInDays($t->notice_date->copy()->startOfDay(), false) : null;
            $given = $t->notice_date && $t->notice_given_on ? (int) $t->notice_given_on->diffInDays($t->notice_date, false) : null;
            $lockEnd = $t->lockInEndsOn();
            $forfeits = $t->notice_date && $lockEnd && (float) $t->security_deposit > 0 && $t->notice_date->lt($lockEnd);

            return [
                'id' => $t->id, 'name' => $t->name, 'phone' => $t->phone,
                'property' => $t->property?->name, 'property_id' => $t->property_id,
                'room' => $t->room_number, 'bed' => $t->bed_number,
                'leaving_on' => $t->notice_date?->toDateString(), 'notice_given_on' => $t->notice_given_on?->toDateString(),
                'days_left' => $daysLeft, 'notice_days_given' => $given,
                'notice_period_days' => $t->notice_period_days ? (int) $t->notice_period_days : null, 'notice_period' => $t->noticePeriodLabel(),
                'short_notice' => $given !== null && (int) $t->notice_period_days > 0 && $given < (int) $t->notice_period_days,
                'lock_in_ends' => $lockEnd?->toDateString(), 'leaving_before_lock_in' => (bool) $forfeits,
                'rent_due' => (float) ($due[$t->id] ?? 0),
                'deposit' => (float) ($t->security_deposit_paid ?? $t->security_deposit ?? 0),
                'reason' => $t->notice_reason,
            ];
        })->values();

        $staying = Tenant::whereIn('property_id', $ids)->where('status', 'active')->when($pg, fn ($x) => $x->where('property_id', $pg))
            ->with('property:id,name')->orderByRaw('notice_period_days IS NULL')->orderBy('name')->get();

        return $this->ok([
            'stats' => [
                'on_notice' => $rows->count(),
                'week' => $rows->filter(fn ($r) => $r['days_left'] !== null && $r['days_left'] >= 0 && $r['days_left'] <= 7)->count(),
                'passed' => $rows->filter(fn ($r) => $r['days_left'] !== null && $r['days_left'] < 0)->count(),
                'no_date' => $rows->whereNull('leaving_on')->count(),
                'deposit' => $rows->where('leaving_before_lock_in', false)->sum('deposit'),
            ],
            'leaving' => $rows,
            'staying' => $staying->map(fn ($t) => [
                'id' => $t->id, 'name' => $t->name, 'phone' => $t->phone, 'property' => $t->property?->name,
                'room' => $t->room_number, 'bed' => $t->bed_number, 'moved_in' => $t->move_in_date?->toDateString(),
                'notice_period_days' => $t->notice_period_days ? (int) $t->notice_period_days : null, 'notice_period' => $t->noticePeriodLabel(),
                'remark' => $t->notice_remark, 'lock_in_ends' => $t->lockInEndsOn()?->toDateString(),
            ])->values(),
            'pgs' => Property::whereIn('id', $ids)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** Put a staying tenant on notice (they told the owner), or change the dates of one already on notice. */
    public function noticeSave(Request $request, $tenantId)
    {
        $t = Tenant::whereIn('property_id', $this->propertyIds($request))->whereIn('status', ['active', 'notice_period'])->find($tenantId);
        if (!$t) {
            return $this->notFound();
        }
        $v = validator($request->all(), [
            'notice_given_on' => 'nullable|date|before_or_equal:today',
            'leaving_on' => 'required|date',
            'reason' => 'nullable|string|max:500',
        ]);
        if ($v->fails()) {
            return $this->fail($v->errors()->first(), $v->errors()->toArray());
        }
        $d = $v->validated();
        $given = $d['notice_given_on'] ?? ($t->notice_given_on?->toDateString() ?? now()->toDateString());
        if ($d['leaving_on'] < $given) {
            return $this->fail('The leaving date cannot be before the day notice was given.');
        }
        $t->update(['status' => 'notice_period', 'notice_given_on' => $given, 'notice_date' => $d['leaving_on'], 'notice_reason' => $d['reason'] ?? $t->notice_reason]);

        return $this->ok(['message' => $t->name . ' is leaving on ' . $t->notice_date->format('d M Y') . '.']);
    }

    /** The tenant is staying after all. */
    public function noticeWithdraw(Request $request, $tenantId)
    {
        $t = Tenant::whereIn('property_id', $this->propertyIds($request))->where('status', 'notice_period')->find($tenantId);
        if (!$t) {
            return $this->notFound();
        }
        $t->update(['status' => 'active', 'notice_date' => null, 'notice_reason' => null, 'notice_given_on' => null]);

        return $this->ok(['message' => 'Notice taken back. ' . $t->name . ' stays.']);
    }

    /** The notice period agreed with a tenant (days; empty = none) and a remark. */
    public function noticeTerms(Request $request, $tenantId)
    {
        $t = Tenant::whereIn('property_id', $this->propertyIds($request))->find($tenantId);
        if (!$t) {
            return $this->notFound();
        }
        $v = validator($request->all(), ['notice_period_days' => 'nullable|integer|min:1|max:365', 'remark' => 'nullable|string|max:255']);
        if ($v->fails()) {
            return $this->fail($v->errors()->first(), $v->errors()->toArray());
        }
        $t->update(['notice_period_days' => $v->validated()['notice_period_days'] ?? null, 'notice_remark' => $v->validated()['remark'] ?? null]);

        return $this->ok(['notice_period' => $t->noticePeriodLabel()]);
    }

    // ── helpers ──────────────────────────────────────────────────────

    private function row(Booking $b): array
    {
        return [
            'id' => $b->id, 'status' => $b->status,
            'name' => $b->name, 'phone' => $b->phone, 'email' => $b->email,
            'property_id' => $b->property_id, 'property' => $b->property?->name,
            'bed_id' => $b->bed_id, 'room_number' => $b->bed?->room?->room_number ?? $b->room_number, 'bed_number' => $b->bed?->bed_number ?? $b->bed_number,
            'bed_label' => $b->bedLabel(),
            'monthly_rent' => $b->monthly_rent, 'security_deposit' => $b->security_deposit,
            'amount_paid' => $b->amount_paid, 'paid_for' => $b->paid_for,
            'payment_method' => $b->payment_method, 'payment_reference' => $b->payment_reference,
            'booked_on' => $b->booked_on?->toDateString(), 'check_in_date' => $b->check_in_date?->toDateString(),
            'days_to_check_in' => $b->check_in_date ? $b->daysToCheckIn() : null,
            'notes' => $b->notes, 'tenant_id' => $b->tenant_id,
            'checked_in_at' => $b->checked_in_at?->toDateString(), 'cancelled_at' => $b->cancelled_at?->toDateString(),
            'cancel_reason' => $b->cancel_reason, 'refund_amount' => $b->refund_amount,
        ];
    }

    /** @return array|\Illuminate\Http\JsonResponse */
    private function validated(Request $request)
    {
        $v = validator($request->all(), [
            'property_id' => ['required', 'integer', Rule::in($this->propertyIds($request))],
            'bed_id' => 'nullable|integer|exists:beds,id',
            'room_number' => 'nullable|string|max:50',
            'bed_number' => 'nullable|string|max:20',
            'name' => 'required|string|max:200',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:150',
            'monthly_rent' => 'required|numeric|min:0',
            'security_deposit' => 'nullable|numeric|min:0',
            'amount_paid' => 'nullable|numeric|min:0',
            'paid_for' => 'nullable|in:' . implode(',', array_keys(Booking::PAID_FOR)),
            'payment_method' => 'nullable|in:' . implode(',', array_keys(Booking::METHODS)),
            'payment_reference' => 'nullable|string|max:100',
            'booked_on' => 'nullable|date',
            'check_in_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ], ['property_id.in' => 'Choose one of your PGs.']);
        if ($v->fails()) {
            return $this->fail($v->errors()->first(), $v->errors()->toArray());
        }
        $data = $v->validated();
        $data['phone'] = substr(preg_replace('/\D/', '', $data['phone']), -10);
        if (strlen($data['phone']) < 10) {
            return $this->fail('Enter a 10-digit mobile number.', ['phone' => ['Enter a 10-digit mobile number.']]);
        }
        $data['booked_on'] = $data['booked_on'] ?? now()->toDateString();
        if ($data['check_in_date'] < $data['booked_on']) {
            return $this->fail('The check-in date cannot be before the booking date.', ['check_in_date' => ['The check-in date cannot be before the booking date.']]);
        }
        $data['paid_for'] = $data['paid_for'] ?? 'deposit';
        $data['amount_paid'] = (float) ($data['amount_paid'] ?? 0);
        if ($data['amount_paid'] > 0 && empty($data['payment_method'])) {
            return $this->fail('How was the money paid? Choose cash, UPI or another way.', ['payment_method' => ['Choose how it was paid.']]);
        }
        if ($data['amount_paid'] <= 0) {
            $data['payment_method'] = null;
            $data['payment_reference'] = null;
        }
        if (!empty($data['bed_id'])) {
            $data['room_number'] = null;
            $data['bed_number'] = null;
        }

        return $data;
    }

    private function holdBed($bedId, int $propertyId): void
    {
        if (!$bedId) {
            return;
        }
        $bed = Bed::where('id', $bedId)->where('property_id', $propertyId)->lockForUpdate()->first();
        if (!$bed || $bed->status !== 'vacant') {
            throw new \RuntimeException('This bed is no longer free. Choose another bed.');
        }
        $bed->update(['status' => 'reserved']);
    }

    private function releaseBed(Booking $b): void
    {
        if ($b->bed_id) {
            Bed::where('id', $b->bed_id)->where('status', 'reserved')->whereNull('tenant_id')->update(['status' => 'vacant']);
        }
    }

    private function booking(Request $request, $id): ?Booking
    {
        return Booking::whereIn('property_id', $this->propertyIds($request))->find($id);
    }

    /** The owner's PGs, or the PGs a manager looks after. */
    private function propertyIds(Request $request): array
    {
        return $request->user()->getManagedPropertyIds()->map(fn ($i) => (int) $i)->all();
    }

    private function ownerId(Request $request): int
    {
        $u = $request->user();

        return $u->role === 'pg_manager' ? (int) $u->owner_id : (int) $u->id;
    }

    private function ok($data)
    {
        return response()->json(['success' => true, 'data' => $data]);
    }

    private function fail(string $message, array $errors = [], int $code = 422)
    {
        return response()->json(['success' => false, 'message' => $message] + ($errors ? ['errors' => $errors] : []), $code);
    }

    private function notFound()
    {
        return response()->json(['success' => false, 'message' => 'Not found'], 404);
    }
}
